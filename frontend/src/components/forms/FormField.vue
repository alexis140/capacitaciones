<script setup>
const props = defineProps({
  modelValue: { type: [String, Number, Array], default: '' },
  type: { type: String, default: 'text' },
  label: { type: String, default: '' },
  inputmode: { type: String, default: undefined },
  placeholder: { type: String, default: '' },
  options: { type: Array, default: () => [] },
  multiple: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  required: { type: Boolean, default: false },
  error: { type: String, default: '' },
  rows: { type: Number, default: 3 },
  min: { type: String, default: '' },
  max: { type: String, default: '' },
})

const emit = defineEmits(['update:modelValue'])

const updateValue = (event) => {
  emit('update:modelValue', event.target.value)
}
</script>

<template>
  <div class="mb-4">
    <label v-if="label" class="mb-1 block text-sm font-medium text-gray-700">
      {{ label }}<span v-if="required" class="text-red-500">*</span>
    </label>

    <select
      v-if="type === 'select'"
      :value="modelValue"
      :disabled="disabled"
      :multiple="multiple"
      :required="required"
      :aria-invalid="Boolean(error)"
      class="w-full rounded-md border px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-itcha-yellow disabled:bg-gray-100"
      :class="error ? 'border-red-500' : 'border-gray-300'"
      @change="updateValue"
    >
      <option v-if="!multiple" value="">{{ placeholder || 'Seleccionar...' }}</option>
      <option
        v-for="option in options"
        :key="option.value ?? option.id"
        :value="option.value ?? option.id"
      >
        {{ option.label ?? option.nombre_completo ?? [option.nombre, option.apellidos].filter(Boolean).join(' ') }}
      </option>
    </select>

    <textarea
      v-else-if="type === 'textarea'"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :required="required"
      :rows="rows"
      :aria-invalid="Boolean(error)"
      class="w-full rounded-md border px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-itcha-yellow disabled:bg-gray-100"
      :class="error ? 'border-red-500' : 'border-gray-300'"
      @input="updateValue"
    ></textarea>

    <input
      v-else
      :type="type"
      :inputmode="inputmode"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :required="required"
      :min="min || undefined"
      :max="max || undefined"
      :aria-invalid="Boolean(error)"
      class="w-full rounded-md border px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-itcha-yellow disabled:bg-gray-100"
      :class="error ? 'border-red-500' : 'border-gray-300'"
      @input="updateValue"
    />

    <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
  </div>
</template>
