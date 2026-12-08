<template>
  <UiBaseSelect
    :id="id"
    :model-value="modelValue"
    :options="options"
    :placeholder="placeholder"
    :disabled="disabled"
    :invalid="invalid"
    @update:modelValue="$emit('update:modelValue', $event)"
    @change="$emit('change', $event)"
  />
</template>

<script setup>
import UiBaseSelect from './ui/BaseSelect.vue';

defineProps({
  modelValue: { type: [String, Number, Boolean, Object], default: '' },
  options: { type: Array, required: true },
  placeholder: { type: String, default: 'Choisir...' },
  id: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
  invalid: { type: Boolean, default: false },
});

defineEmits(['update:modelValue', 'change']);
</script>
