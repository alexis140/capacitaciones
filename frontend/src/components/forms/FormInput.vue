<script setup>
const props = defineProps({
  label: { type: String, required: true },
  modelValue: { type: [String, Number], required: true },
  type: { type: String, default: 'text' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
  placeholder: { type: String, default: '' },
  options: { type: Array, default: () => [] },
  disabled: { type: Boolean, default: false },
  rows: { type: Number, default: 3 },
})

const emit = defineEmits(['update:modelValue', 'blur'])

const onInput = (event) => {
  emit('update:modelValue', event.target.value)
}
</script>

<template>
  <div class="mb-4">
    <label class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}<span v-if="required" class="text-red-500">*</span>
    </label>

    <select
      v-if="type === 'select'"
      :value="modelValue"
      @change="onInput"
      @blur="$emit('blur')"
      :disabled="disabled"
      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow focus:border-transparent disabled:bg-gray-100"
      :class="error ? 'border-red-500' : ''"
    >
      <option value="">Seleccionar...</option>
      <option
        v-for="option in options"
        :key="option.value"
        :value="option.value"
      >
        {{ option.label }}
      </option>
    </select>

    <textarea
      v-else-if="type === 'textarea'"
      :value="modelValue"
      @input="onInput"
      @blur="$emit('blur')"
      :disabled="disabled"
      :placeholder="placeholder"
      :rows="rows"
      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow focus:border-transparent disabled:bg-gray-100"
      :class="error ? 'border-red-500' : ''"
    ></textarea>

    <input
      v-else
      :type="type"
      :value="modelValue"
      @input="onInput"
      @blur="$emit('blur')"
      :disabled="disabled"
      :placeholder="placeholder"
      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-itcha-yellow focus:border-transparent disabled:bg-gray-100"
      :class="error ? 'border-red-500' : ''"
    />

    <p v-if="error" class="mt-1 text-sm text-red-500">{{ error }}</p>
  </div>
</template>
