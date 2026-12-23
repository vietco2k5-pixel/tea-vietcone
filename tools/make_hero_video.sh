#!/usr/bin/env bash
# Tạo video đầu trang chủ từ một video gốc: cắt, bỏ tiếng, nối mượt điểm lặp, nén hai bản và lấy ảnh bìa.
# Dùng: tools/make_hero_video.sh <video gốc> [giây bắt đầu=0] [số giây=8]
set -euo pipefail
src=${1:?Thiếu video gốc}; start=${2:-0}; len=${3:-8}
fade=1 # một giây cuối hòa dần vào đoạn đầu để vòng lặp không bị giật
out="$(cd "$(dirname "$0")/.." && pwd)/resources/media/hero"
mkdir -p "$out"

encode() { # <rộng> <cao> <crf> <tốc độ bit tối đa> <file>
  ffmpeg -hide_banner -loglevel error -y -ss "$start" -t "$((len + fade))" -i "$src" -an -filter_complex "
    [0:v]fps=25,scale=$1:$2:force_original_aspect_ratio=increase,crop=$1:$2,split[a][b];
    [a]trim=start=$fade,setpts=PTS-STARTPTS[main];
    [b]trim=end=$fade,setpts=PTS-STARTPTS[head];
    [main][head]xfade=transition=fade:duration=$fade:offset=$((len - fade)),format=yuv420p[v]" -map "[v]" \
    -c:v libx264 -profile:v high -preset slow -crf "$3" -maxrate "$4" -bufsize "$4" -g 50 -movflags +faststart "$out/$5"
}
encode 1920 1080 27 2600k may-tinh.mp4
encode 960 720 28 1200k dien-thoai.mp4
ffmpeg -hide_banner -loglevel error -y -i "$out/may-tinh.mp4" -frames:v 1 -q:v 5 "$out/anh-bia.jpg"
ls -lh "$out"
