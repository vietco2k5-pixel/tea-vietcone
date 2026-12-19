import { afterEach, describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import VoiceButton from './VoiceButton.vue';

type W = typeof window & { SpeechRecognition?: unknown; webkitSpeechRecognition?: unknown };

class FakeRecognition {
  static last: FakeRecognition | null = null;
  lang = '';
  interimResults = true;
  onresult: ((e: unknown) => void) | null = null;
  onend: (() => void) | null = null;
  onerror: (() => void) | null = null;
  started = false;
  constructor() {
    FakeRecognition.last = this;
  }
  start() {
    this.started = true;
  }
  stop() {
    this.onend?.();
  }
}

describe('VoiceButton', () => {
  afterEach(() => {
    delete (window as W).SpeechRecognition;
    delete (window as W).webkitSpeechRecognition;
  });

  it('không có SpeechRecognition thì không hiện nút', () => {
    const w = mount(VoiceButton);
    expect(w.find('button').exists()).toBe(false);
  });

  it('có SpeechRecognition thì nghe tiếng Việt và phát result', async () => {
    (window as W).webkitSpeechRecognition = FakeRecognition;
    const w = mount(VoiceButton);
    await w.find('button').trigger('click');
    const rec = FakeRecognition.last!;
    expect(rec.started).toBe(true);
    expect(rec.lang).toBe('vi-VN');
    rec.onresult?.({ results: [[{ transcript: 'chè móc câu dưới 200 nghìn' }]] });
    expect(w.emitted('result')?.[0]).toEqual(['chè móc câu dưới 200 nghìn']);
  });
});
