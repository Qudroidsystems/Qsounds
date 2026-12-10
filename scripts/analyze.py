"""Tempo and key of a song, printed as JSON: {"bpm": 124.0, "key": "A Minor"}.

Used by App\\Jobs\\SeparateStems. Needs librosa (pip install librosa); without it the job
simply leaves tempo and key empty.
"""
import json
import sys

import numpy as np
import librosa

NOTES = ['C', 'C#', 'D', 'Eb', 'E', 'F', 'F#', 'G', 'Ab', 'A', 'Bb', 'B']
# Krumhansl-Schmuckler key profiles
MAJOR = np.array([6.35, 2.23, 3.48, 2.33, 4.38, 4.09, 2.52, 5.19, 2.39, 3.66, 2.29, 2.88])
MINOR = np.array([6.33, 2.68, 3.52, 5.38, 2.60, 3.53, 2.54, 4.75, 3.98, 2.69, 3.34, 3.17])


def main(path):
    y, sr = librosa.load(path, sr=22050, mono=True, duration=240)
    tempo, _ = librosa.beat.beat_track(y=y, sr=sr)
    bpm = float(np.atleast_1d(tempo)[0])

    chroma = librosa.feature.chroma_cqt(y=y, sr=sr).mean(axis=1)
    best, name = -2.0, None
    for i in range(12):
        for profile, mode in ((MAJOR, 'Major'), (MINOR, 'Minor')):
            r = np.corrcoef(np.roll(profile, i), chroma)[0, 1]
            if r > best:
                best, name = r, f'{NOTES[i]} {mode}'
    print(json.dumps({'bpm': round(bpm, 1), 'key': name}))


if __name__ == '__main__':
    main(sys.argv[1])
