<script setup lang="ts">
const model = defineModel({
  type: String,
  required: false,
});
defineProps({
  rules: {
    type: String,
    required: false,
    default: '',
  },
  name: {
    type: String,
    required: true,
  },
  label: {
    type: String,
    required: true,
  },
  disabled: {
    type: Boolean,
    required: false,
    default: false,
  },
  type: {
    type: String,
    required: false,
    default: 'text',
  },
  color: {
    type: String,
    required: false,
    default: 'primaryCustom',
  },
  checked: {
    type: Boolean,
    required: false,
    default: false,
  },
  labelColor: {
    type: String,
    required: false,
    default: 'gray-900',
  },
  reverse: {
    type: Boolean,
    required: false,
    default: false,
  },
});
const badgeClassFor = (colorProp: string) => badgeClass(colorProp);
</script>

<template>
  <fieldset>
    <div class="space-y-5">
      <div
        :class="[
          reverse ? 'flex-row-reverse justify-between' : 'flex-row',
          'group flex cursor-pointer items-center gap-3',
        ]"
      >
        <div class="flex shrink-0 items-center">
          <div class="group/checkbox grid size-5 grid-cols-1 place-items-center">
            <input
              :id="name"
              v-model="model"
              :name="name"
              type="checkbox"
              :checked="checked"
              :disabled="disabled"
              class="col-start-1 row-start-1 size-5 cursor-pointer appearance-none rounded-md border-2 border-slate-300 bg-white transition-all duration-200 ease-in-out checked:border-indigo-600 checked:bg-indigo-600 indeterminate:border-indigo-600 indeterminate:bg-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-50 disabled:checked:bg-slate-200"
            />
            <svg
              class="pointer-events-none col-start-1 row-start-1 size-3.5 stroke-white group-has-[:disabled]/checkbox:stroke-slate-400"
              viewBox="0 0 14 14"
              fill="none"
            >
              <path
                class="opacity-0 transition-opacity duration-200 group-has-[:checked]/checkbox:opacity-100"
                d="M3 8L6 11L11 3.5"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
              <path
                class="opacity-0 transition-opacity duration-200 group-has-[:indeterminate]/checkbox:opacity-100"
                d="M3 7H11"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
              />
            </svg>
          </div>
        </div>

        <div class="flex-1 text-sm/6">
          <label
            v-if="type === 'badge'"
            :for="name"
            :class="[badgeClassFor(color), 'cursor-pointer select-none']"
          >
            <span
              :class="[BADGE_DOT_BASE, badgeDotClass(color)]"
              :style="badgeDotStyle(color)"
              aria-hidden="true"
            />
            {{ label }}
          </label>
          <label
            v-else
            :for="name"
            :class="[
              'cursor-pointer select-none font-medium transition-colors duration-200',
              labelColor ? 'text-' + labelColor : 'text-slate-700 group-hover:text-slate-900',
            ]"
          >
            {{ label }}
          </label>
        </div>
      </div>
    </div>
  </fieldset>
</template>
