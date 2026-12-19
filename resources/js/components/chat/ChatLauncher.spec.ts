import { describe, expect, it, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import ChatLauncher from './ChatLauncher.vue';
import { useUiStore } from '@/stores/ui';

describe('ChatLauncher', () => {
  beforeEach(() => setActivePinia(createPinia()));

  it('opens the chat panel on click and closes with Escape', async () => {
    const w = mount(ChatLauncher, { attachTo: document.body });
    const ui = useUiStore();
    await w.find('button[aria-label="Hỏi trợ lý chè"]').trigger('click');
    expect(ui.chatOpen).toBe(true);
    expect(w.find('[data-test="chat-panel"]').exists()).toBe(true);
    await w.find('[data-test="chat-panel"]').trigger('keydown', { key: 'Escape' });
    expect(ui.chatOpen).toBe(false);
    w.unmount();
  });

  it('prefills the input when opened with a question', async () => {
    const w = mount(ChatLauncher);
    const ui = useUiStore();
    ui.openChat('Chè biếu tầm 500 nghìn');
    await w.vm.$nextTick();
    expect((w.find('[data-test="chat-input"]').element as HTMLTextAreaElement).value).toBe('Chè biếu tầm 500 nghìn');
  });
});
