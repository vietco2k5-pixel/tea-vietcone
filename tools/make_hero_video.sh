#!/usr/bin/env bash
# Tạo video đầu trang chủ (máy tính) và ảnh cho điện thoại từ một video gốc.
# Dùng: tools/make_hero_video.sh <video gốc> [giây bắt đầu vòng lặp=0] [giây lấy ảnh điện thoại=giây bắt đầu]
# Vòng lặp chạy từ giây bắt đầu tới hết video rồi nối phần đầu; nên chọn đúng chỗ chuyển cảnh để điểm lặp không bị giật.
set -euo pipefail
src=${1:?Thiếu video gốc}; start=${2:-0}; photo=${3:-$start}
fade=0.4 # chỗ nối cuối video với đầu video được hòa dần
out="$(cd "$(dirname "$0")/.." && pwd)/resources/media/hero"
mkdir -p "$out"
ff() { ffmpeg -hide_banner -loglevel error -y "$@"; }

prep="fps=30,scale=1600:900:force_original_aspect_ratio=increase:flags=lanczos,crop=1600:900,setsar=1"
if [ "$start" = 0 ]; then
  graph="[0:v]$prep,format=yuv420p[v]"
else
  tail=$(awk -v s="$start" -v d="$(ffprobe -v error -show_entries stream=duration -select_streams v -of csv=p=0 "$src")" 'BEGIN{print d-s}')
  graph="[0:v]$prep,split[a][b];[a]trim=start=$start,setpts=PTS-STARTPTS[tail];[b]trim=end=$start,setpts=PTS-STARTPTS[head];
    [tail][head]xfade=transition=fade:duration=$fade:offset=$(awk -v t="$tail" -v f="$fade" 'BEGIN{print t-f-0.04}'),format=yuv420p[v]"
fi
ff -i "$src" -an -map_metadata -1 -filter_complex "$graph" -map "[v]" -c:v libx264 -profile:v high -preset slow \
  -crf 26 -maxrate 2100k -bufsize 4200k -g 60 -movflags +faststart "$out/may-tinh.mp4"
ff -i "$out/may-tinh.mp4" -frames:v 1 -q:v 4 "$out/may-tinh.jpg"
ff -ss "$photo" -i "$src" -frames:v 1 -vf "scale=1600:-2:flags=lanczos" -q:v 4 "$out/dien-thoai.jpg"
ls -lh "$out"
