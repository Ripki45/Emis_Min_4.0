<script setup lang="ts">
import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        placeholder?: string;
        minHeight?: number;
    }>(),
    {
        modelValue: '',
        placeholder: 'Tulis konten di sini…',
        minHeight: 200,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const editorContainer = ref<HTMLElement | null>(null);
let quillInstance: Quill | null = null;
let isInternalChange = false;

function escapeHtml(text: string): string {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function normalizeToHtml(raw: string): string {
    const trimmed = (raw ?? '').trim();
    if (!trimmed) return '';
    if (/<[a-z][\s\S]*>/i.test(trimmed)) {
        return trimmed;
    }
    return trimmed
        .split('\n')
        .map((line) => `<p>${line.trim() === '' ? '<br>' : escapeHtml(line)}</p>`)
        .join('');
}

onMounted(() => {
    if (!editorContainer.value) return;

    quillInstance = new Quill(editorContainer.value, {
        theme: 'snow',
        placeholder: props.placeholder,
        modules: {
            toolbar: [
                [{ header: [2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                [{ align: [] }],
                ['link', 'blockquote'],
                ['clean'],
            ],
        },
    });

    const initialHtml = normalizeToHtml(props.modelValue);
    if (initialHtml) {
        quillInstance.clipboard.dangerouslyPasteHTML(initialHtml);
    }

    quillInstance.on('text-change', () => {
        if (!quillInstance) return;
        isInternalChange = true;
        const html = quillInstance.getSemanticHTML();
        const plain = quillInstance.getText().trim();
        emit('update:modelValue', plain === '' ? '' : html);
        queueMicrotask(() => {
            isInternalChange = false;
        });
    });
});

watch(
    () => props.modelValue,
    (newVal) => {
        if (!quillInstance || isInternalChange) return;
        const currentHtml = quillInstance.getSemanticHTML();
        const normalized = normalizeToHtml(newVal);
        if (normalized !== currentHtml) {
            if (!normalized) {
                quillInstance.setText('');
            } else {
                quillInstance.clipboard.dangerouslyPasteHTML(normalized);
            }
        }
    },
);

onBeforeUnmount(() => {
    quillInstance = null;
});
</script>

<template>
    <div
        class="quill-wrapper overflow-hidden rounded-xl border border-input bg-background shadow-xs transition-[border-color,box-shadow] focus-within:border-ring focus-within:ring-2 focus-within:ring-ring/25"
    >
        <div
            ref="editorContainer"
            :style="{ minHeight: `${minHeight}px` }"
        />
    </div>
</template>

<style scoped>
.quill-wrapper :deep(.ql-toolbar.ql-snow) {
    border: none;
    border-bottom: 1px solid var(--border);
    background-color: color-mix(in oklab, var(--muted) 45%, transparent);
    padding: 0.5rem 0.75rem;
    font-family: inherit;
}

.quill-wrapper :deep(.ql-container.ql-snow) {
    border: none;
    font-family: inherit;
    font-size: 0.875rem;
    line-height: 1.65;
    color: var(--foreground);
}

.quill-wrapper :deep(.ql-editor) {
    min-height: inherit;
    padding: 0.875rem 1rem;
}

.quill-wrapper :deep(.ql-editor.ql-blank::before) {
    color: color-mix(in oklab, var(--muted-foreground) 75%, transparent);
    font-style: normal;
}

.quill-wrapper :deep(.ql-stroke) {
    stroke: var(--foreground);
    opacity: 0.78;
}

.quill-wrapper :deep(.ql-fill) {
    fill: var(--foreground);
    opacity: 0.78;
}

.quill-wrapper :deep(.ql-picker-label) {
    color: var(--foreground);
}

.quill-wrapper :deep(.ql-picker-options) {
    background-color: var(--popover);
    color: var(--popover-foreground);
    border-color: var(--border);
    border-radius: 0.5rem;
}
</style>
