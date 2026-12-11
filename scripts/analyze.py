"""Tempo, key and chords of a song, printed as JSON:

    {"bpm": 124.0, "key": "A Minor", "chords": [[0.0, 2.4, "Am"], [2.4, 4.8, "F"], ...]}

Used by App\\Jobs\\SeparateStems. Needs librosa (pip install librosa); without it the job
simply leaves tempo, key and chords empty.

    python3 analyze.py SONG [HARMONIC_STEM ...]

Tempo and key come from the whole song. Chords come from the harmonic stems when given
(bass, guitar, piano, other: drums and vocals only blur them), else from the song.
"""
import json
import sys

import numpy as np
import librosa

NOTES = ['C', 'C#', 'D', 'Eb', 'E', 'F', 'F#', 'G', 'Ab', 'A', 'Bb', 'B']
# Krumhansl-Schmuckler key profiles
MAJOR = np.array([6.35, 2.23, 3.48, 2.33, 4.38, 4.09, 2.52, 5.19, 2.39, 3.66, 2.29, 2.88])
MINOR = np.array([6.33, 2.68, 3.52, 5.38, 2.60, 3.53, 2.54, 4.75, 3.98, 2.69, 3.34, 3.17])

SR = 22050
HOP = 4096  # ~0.19 s per frame


def tempo_and_key(y):
    tempo, _ = librosa.beat.beat_track(y=y, sr=SR)
    bpm = float(np.atleast_1d(tempo)[0])
    chroma = librosa.feature.chroma_cqt(y=y, sr=SR).mean(axis=1)
    best, name = -2.0, None
    for i in range(12):
        for profile, mode in ((MAJOR, 'Major'), (MINOR, 'Minor')):
            r = np.corrcoef(np.roll(profile, i), chroma)[0, 1]
            if r > best:
                best, name = r, f'{NOTES[i]} {mode}'
    return round(bpm, 1), name


def chords(y):
    """Chord per frame by template matching (major, minor, 7, m7, with the bass favouring the
    root), smoothed with a Viterbi pass so chords only change when the music clearly moves."""
    harmonic = librosa.effects.harmonic(y)
    chroma = librosa.feature.chroma_cqt(y=harmonic, sr=SR, hop_length=HOP)               # (12, frames)
    bass = librosa.feature.chroma_cqt(y=harmonic, sr=SR, hop_length=HOP, fmin=librosa.note_to_hz('C1'), n_octaves=3)
    energy = librosa.feature.rms(y=y, frame_length=HOP * 2, hop_length=HOP)[0]
    n = min(chroma.shape[1], bass.shape[1], len(energy))
    chroma, bass, energy = chroma[:, :n], bass[:, :n], energy[:n]
    chroma = chroma / (np.linalg.norm(chroma, axis=0, keepdims=True) + 1e-9)
    bass = bass / (np.linalg.norm(bass, axis=0, keepdims=True) + 1e-9)

    shapes = [('', [0, 4, 7]), ('m', [0, 3, 7]), ('7', [0, 4, 7, 10]), ('m7', [0, 3, 7, 10])]
    names, templates, roots = [], [], []
    for r in range(12):
        for suffix, ints in shapes:
            t = np.zeros(12)
            for i in ints:
                t[(r + i) % 12] = 1.2 if i == 0 else 1.0
            templates.append(t / np.linalg.norm(t))
            names.append(NOTES[r] + suffix)
            roots.append(r)
    templates = np.array(templates)                                        # (48, 12)
    score = templates @ chroma                                             # (48, frames)
    score -= np.array([0.04 if nm.endswith('7') else 0 for nm in names])[:, None]
    score += 0.18 * bass[np.array(roots), :]
    quiet = energy <= np.percentile(energy, 15) * 1.2
    score[:, quiet] = 0
    none = np.where(quiet, 1.0, 0.35)[None, :]
    score = np.vstack([score, none])                                       # last = no chord

    # Viterbi with a cost for changing chord.
    change = 0.22
    states, frames = score.shape
    best = score[:, 0].copy()
    back = np.zeros((frames, states), dtype=np.int16)
    for f in range(1, frames):
        top = int(np.argmax(best))
        move = best[top] - change
        stay = best >= move
        back[f] = np.where(stay, np.arange(states), top)
        best = np.where(stay, best, move) + score[:, f]
    path = np.zeros(frames, dtype=np.int16)
    s = int(np.argmax(best))
    for f in range(frames - 1, -1, -1):
        path[f] = s
        s = back[f, s]

    sec = HOP / SR
    spans = []
    start = 0
    for f in range(1, frames + 1):
        if f == frames or path[f] != path[start]:
            st = int(path[start])
            if st < len(names):
                spans.append([round(start * sec, 2), round(f * sec, 2), names[st]])
            start = f
    merged = []
    for c in spans:
        if merged and (c[2] == merged[-1][2] or c[1] - c[0] < 0.6):
            merged[-1][1] = c[1]
        else:
            merged.append(c)
    # A short gap (a chord ringing out) belongs to the chord before it.
    for a, b in zip(merged, merged[1:]):
        if b[0] - a[1] < 2.0:
            a[1] = b[0]
    return merged


def main(path, harmonic_paths):
    y, _ = librosa.load(path, sr=SR, mono=True, duration=600)
    bpm, key = tempo_and_key(y[: SR * 240])
    h = None
    for p in harmonic_paths:
        try:
            s, _ = librosa.load(p, sr=SR, mono=True, duration=600)
        except Exception:
            continue
        h = s if h is None else h[: len(s)] + s[: len(h)]
    try:
        found = chords(h if h is not None else y)
    except Exception:
        found = []
    print(json.dumps({'bpm': bpm, 'key': key, 'chords': found}))


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2:])
