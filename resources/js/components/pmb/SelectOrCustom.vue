<script setup lang="ts">
import { computed, ref, watch } from "vue";

const props = withDefaults(
    defineProps<{
        modelValue: string;
        options: string[];
        placeholder?: string;
        customPlaceholder?: string;
        disabled?: boolean;
        error?: string;
    }>(),
    {
        placeholder: "-- Pilih --",
        customPlaceholder: "Ketikkan manual di sini…",
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: "update:modelValue", value: string): void;
}>();

const OTHER_KEY = "__LAINNYA__";
const isCustomSelected = ref(false);

const selectValue = computed(() => {
    if (isCustomSelected.value) return OTHER_KEY;
    if (!props.modelValue) return "";
    return props.options.includes(props.modelValue)
        ? props.modelValue
        : OTHER_KEY;
});

watch(
    () => props.modelValue,
    (val) => {
        if (val && !props.options.includes(val)) {
            isCustomSelected.value = true;
        }
    },
    { immediate: true },
);

function onSelectChange(event: Event) {
    const val = (event.target as HTMLSelectElement).value;
    if (val === OTHER_KEY) {
        isCustomSelected.value = true;
        if (props.options.includes(props.modelValue)) {
            emit("update:modelValue", "");
        }
    } else {
        isCustomSelected.value = false;
        emit("update:modelValue", val);
    }
}

function onCustomInput(event: Event) {
    emit("update:modelValue", (event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="space-y-1.5">
        <select
            :value="selectValue"
            :disabled="disabled"
            class="field disabled:cursor-not-allowed disabled:opacity-50"
            :class="{ 'border-red-500': error }"
            @change="onSelectChange"
        >
            <option value="">{{ placeholder }}</option>
            <option v-for="opt in options" :key="opt" :value="opt">
                {{ opt }}
            </option>
            <option :value="OTHER_KEY">Lainnya (Ketik Manual)</option>
        </select>

        <input
            v-if="selectValue === OTHER_KEY"
            :value="options.includes(modelValue) ? '' : modelValue"
            type="text"
            :disabled="disabled"
            :placeholder="customPlaceholder"
            class="field border-emerald-500/70 disabled:opacity-50"
            @input="onCustomInput"
        />

        <p v-if="error" class="text-[11px] text-red-500">{{ error }}</p>
    </div>
</template>
