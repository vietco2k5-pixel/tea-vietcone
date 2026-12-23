import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';
import HeroMedia from './HeroMedia.vue';

const files = { video: '/v.mp4', poster: '/p.jpg', photo: '/a.jpg' };
const play = vi.fn(() => Promise.resolve());
const pause = vi.fn();
let see: (on: boolean) => void;

function device(...matching: string[]) {
  vi.stubGlobal('matchMedia', (q: string) => ({ matches: matching.some((m) => q.includes(m)) }));
}
async function hero() {
  const w = mount({ components: { HeroMedia }, setup: () => ({ files }), template: '<section><HeroMedia :files="files" /></section>' }, { attachTo: document.body });
  see?.(true);
  await flushPromises();
  return w;
}
beforeEach(() => {
  vi.stubGlobal('requestIdleCallback', (f: () => void) => f());
  vi.stubGlobal('IntersectionObserver', class {
    constructor(cb: (e: { isIntersecting: boolean }[]) => void) { see = (on) => cb([{ isIntersecting: on }]); }
    observe() {}
    disconnect() {}
  });
  vi.spyOn(HTMLMediaElement.prototype, 'play').mockImplementation(play);
  vi.spyOn(HTMLMediaElement.prototype, 'pause').mockImplementation(pause);
});
enableAutoUnmount(afterEach);
afterEach(() => { vi.unstubAllGlobals(); vi.restoreAllMocks(); play.mockClear(); pause.mockClear(); });

test('máy có chuột: trỏ vào thì chạy, rời đi hoặc cuộn qua thì dừng', async () => {
  device('hover: hover');
  const w = await hero();
  const v = w.get('[data-test="hero-video"]');
  expect(v.attributes('src')).toBe('/v.mp4');
  await v.trigger('canplay');
  expect(play).not.toHaveBeenCalled();
  await w.trigger('pointerenter');
  expect(play).toHaveBeenCalledTimes(1);
  pause.mockClear();
  await w.trigger('pointerleave');
  expect(pause).toHaveBeenCalledTimes(1);
  await w.trigger('pointerenter');
  see(false);
  expect(pause).toHaveBeenCalledTimes(2);
});

test.each([['điện thoại', []], ['máy tính bật giảm chuyển động', ['hover: hover', 'prefers-reduced-motion']]])('%s: chỉ có ảnh, không tải video', async (_, media) => {
  device(...media);
  const w = await hero();
  expect(w.find('video').exists()).toBe(false);
  expect(w.get('img').attributes('src')).toBe('/a.jpg');
});
