import schema from '../data/traceability.json';

/** Các mục truy xuất nguồn gốc, dùng chung với máy chủ (App\Domain\Catalog\Traceability). */
export interface TraceField { key: string; label: string; hint?: string; map?: boolean }
export interface TraceSectionDef { key: string; title: string; icon: string; steps: string | null; fields: TraceField[] }
export const TRACE_SCHEMA = schema as TraceSectionDef[];

export interface TraceSectionForm { fields: Record<string, string>; steps: string; note: string; images: string[] }
export interface TraceForm { certificates: string; sections: Record<string, TraceSectionForm> }
/** Dữ liệu như máy chủ lưu. */
export type TraceData = { certificates?: string[] } & Record<string, unknown>;

const lines = (s: string) => s.split('\n').map((x) => x.trim()).filter(Boolean);

export function toTraceForm(data?: TraceData | null): TraceForm {
  return {
    certificates: (data?.certificates ?? []).join('\n'),
    sections: Object.fromEntries(TRACE_SCHEMA.map((s) => {
      const row = (data?.[s.key] ?? {}) as Record<string, unknown>;
      return [s.key, {
        fields: Object.fromEntries(s.fields.map((f) => [f.key, (row[f.key] as string) ?? ''])),
        steps: ((row.steps as string[]) ?? []).join('\n'), note: (row.note as string) ?? '', images: [...((row.images as string[]) ?? [])],
      }];
    })),
  };
}

export function fromTraceForm(form: TraceForm): TraceData {
  return {
    certificates: lines(form.certificates),
    ...Object.fromEntries(Object.entries(form.sections).map(([k, s]) => [k, { ...s.fields, steps: lines(s.steps), note: s.note, images: s.images }])),
  };
}

/** Số ô đã điền trong một mục, để biết mục nào còn trống. */
export const filledCount = (s: TraceSectionForm) =>
  Object.values(s.fields).filter((v) => v.trim()).length + (s.steps.trim() ? 1 : 0) + (s.note.trim() ? 1 : 0) + (s.images.length ? 1 : 0);
