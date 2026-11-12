#!/usr/bin/env bash
# UPDATE-04 W7 — server ASR for «التسميع الآلي» (ON OUR SERVER ONLY; children's voices never leave it).
# whisper.cpp built natively (this VPS: Sandy Bridge, no AVX/F16C → prebuilt CTranslate2/ONNX wheels are unsafe) +
# tarteel-ai/whisper-base-ar-quran (Apache-2.0) converted by US from the OFFICIAL weights → ggml → int8 (q8_0).
# Measured on 209.74.95.30: ≈ 0.55–0.85× real time with 4 threads (greedy, no flash-attn). Idempotent.
set -euo pipefail
D=${ASR_DIR:-/opt/khota-asr}
sudo -n mkdir -p "$D" && sudo -n chown "$(id -un)":"$(id -gn)" "$D"
python3 -m pip install --user --quiet cmake
CM=~/.local/bin/cmake
[ -d "$D/whisper.cpp" ] || git clone --depth 1 https://github.com/ggml-org/whisper.cpp.git "$D/whisper.cpp"
$CM -S "$D/whisper.cpp" -B "$D/whisper.cpp/build" -DCMAKE_BUILD_TYPE=Release -DGGML_NATIVE=ON -DWHISPER_BUILD_TESTS=OFF -DBUILD_SHARED_LIBS=OFF
$CM --build "$D/whisper.cpp/build" -j 3 --target whisper-cli whisper-quantize
if [ ! -f "$D/models/ggml-model-q8_0.bin" ]; then
  python3 -m venv "$D/conv" && "$D/conv/bin/pip" install --quiet --upgrade pip
  "$D/conv/bin/pip" install --quiet "torch==2.4.1" --index-url https://download.pytorch.org/whl/cpu
  "$D/conv/bin/pip" install --quiet "transformers==4.46.3" "numpy<2"
  mkdir -p "$D/hf/whisper-base-ar-quran" "$D/models"
  for f in config.json pytorch_model.bin added_tokens.json merges.txt normalizer.json preprocessor_config.json special_tokens_map.json tokenizer_config.json vocab.json; do
    curl -sfL -o "$D/hf/whisper-base-ar-quran/$f" "https://huggingface.co/tarteel-ai/whisper-base-ar-quran/resolve/main/$f"
  done
  echo "ec75894993a4570a237b2b1c19fd8a448f1e8f6e083cfab699574f7be53874fa  $D/hf/whisper-base-ar-quran/pytorch_model.bin" | sha256sum -c -
  # the converter reads max_length (1024) as the text context; the model's positional embedding is max_target_positions (448)
  python3 -c "import json,sys; p=sys.argv[1]; c=json.load(open(p)); c['max_length']=c['max_target_positions']; json.dump(c,open(p,'w'),indent=2)" "$D/hf/whisper-base-ar-quran/config.json"
  [ -d "$D/openai-whisper" ] || git clone --depth 1 https://github.com/openai/whisper.git "$D/openai-whisper"
  "$D/conv/bin/python" "$D/whisper.cpp/models/convert-h5-to-ggml.py" "$D/hf/whisper-base-ar-quran" "$D/openai-whisper" "$D/models"
  "$D/whisper.cpp/build/bin/whisper-quantize" "$D/models/ggml-model.bin" "$D/models/ggml-model-q8_0.bin" q8_0
fi
echo "ASR ready: $D/models/ggml-model-q8_0.bin — worker: queue:work redis-asr --queue=asr --timeout=1560 --tries=1 (see crontab line in DECISIONS)"
