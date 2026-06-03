#!/usr/bin/env python3
"""Local open-source Whisper transcription helper for local_cefrspeakingeval."""

import argparse
import json
import sys


def transcribe_with_faster_whisper(audio_path, model_name):
    from faster_whisper import WhisperModel

    model = WhisperModel(
        model_name,
        device="cpu",
        compute_type="int8",
    )
    segments, info = model.transcribe(audio_path, beam_size=1, language="en")
    text = " ".join(segment.text.strip() for segment in segments).strip()
    return {
        "text": text,
        "language": getattr(info, "language", "en") or "en",
        "backend": "faster_whisper",
    }

def transcribe_with_transformers(audio_path, model_name):
    from transformers import pipeline

    pipe = pipeline(
        "automatic-speech-recognition",
        model=model_name,
        device=-1,
    )
    result = pipe(audio_path)
    return {
        "text": str(result.get("text", "")).strip(),
        "language": "en",
        "backend": "transformers",
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--audio", required=True)
    parser.add_argument("--model", default="openai/whisper-large-v3")
    args = parser.parse_args()

    errors = []
    for runner in (transcribe_with_faster_whisper, transcribe_with_transformers):
        try:
            result = runner(args.audio, args.model)
            if not result["text"]:
                raise RuntimeError("transcription returned empty text")
            print(json.dumps(result))
            return 0
        except Exception as exc:
            errors.append(f"{runner.__name__}: {exc}")

    print(
        "No local Whisper backend is available. Install faster-whisper, or transformers with torch. "
        "Details: " + " | ".join(errors),
        file=sys.stderr,
    )
    return 2


if __name__ == "__main__":
    raise SystemExit(main())
