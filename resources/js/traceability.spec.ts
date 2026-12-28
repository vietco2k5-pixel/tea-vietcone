import { describe, expect, it } from 'vitest';
import { filledCount, fromTraceForm, TRACE_SCHEMA, toTraceForm } from './traceability';

describe('traceability', () => {
  it('đổi qua lại giữa dữ liệu lưu và form mà không mất nội dung', () => {
    const saved = { certificates: ['OCOP 4 sao', 'VietGAP'], material: { region: 'Đồi Hồng Thái', steps: ['Hái', 'Nhặt'], images: ['media:3'] } };
    const form = toTraceForm(saved);
    expect(form.sections.material.steps).toBe('Hái\nNhặt');
    expect(filledCount(form.sections.material)).toBe(3);
    expect(filledCount(form.sections.facility)).toBe(0);
    const back = fromTraceForm(form) as Record<string, any>;
    expect(back.certificates).toEqual(saved.certificates);
    expect(back.material).toMatchObject(saved.material);
  });

  it('bỏ dòng trống ở các bước và có đủ bốn mục', () => {
    const form = toTraceForm(null);
    form.sections.processing.steps = 'Diệt men\n\n  Vò  \n';
    expect((fromTraceForm(form).processing as { steps: string[] }).steps).toEqual(['Diệt men', 'Vò']);
    expect(TRACE_SCHEMA.map((s) => s.title)).toEqual(['Nguồn nguyên liệu', 'Thông tin cơ sở', 'Kỹ thuật chế biến', 'Thông tin thành phẩm']);
  });
});
