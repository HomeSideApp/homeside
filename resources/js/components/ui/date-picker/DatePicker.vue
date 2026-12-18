<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed, nextTick, ref, watch } from "vue"
import { CalendarDays, ChevronDown, ChevronLeft, ChevronRight } from "@lucide/vue"
import { useI18n } from "vue-i18n"
import { cn } from "@/lib/utils"
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover"

defineOptions({
  inheritAttrs: false,
})

const props = withDefaults(
  defineProps<{
    modelValue?: string
    min?: string
    max?: string
    placeholder?: string
    id?: string
    class?: HTMLAttributes["class"]
  }>(),
  {
    modelValue: "",
  },
)

const emit = defineEmits<{
  (e: "update:modelValue", value: string): void
}>()

const { t, locale } = useI18n()

const ISO_DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/

function parseIsoDate(value: string | undefined): Date | null {
  if (!value || !ISO_DATE_PATTERN.test(value)) {
    return null
  }

  const [year, month, day] = value.split("-").map(Number)
  const date = new Date(year, month - 1, day)

  if (
    date.getFullYear() !== year ||
    date.getMonth() !== month - 1 ||
    date.getDate() !== day
  ) {
    return null
  }

  return date
}

function toIsoDate(date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, "0")
  const day = String(date.getDate()).padStart(2, "0")

  return `${year}-${month}-${day}`
}

function startOfMonth(date: Date): Date {
  return new Date(date.getFullYear(), date.getMonth(), 1)
}

const open = ref(false)
const mode = ref<"days" | "monthYear">("days")
const viewDate = ref<Date>(
  startOfMonth(parseIsoDate(props.modelValue) ?? new Date()),
)

const monthListRef = ref<HTMLElement | null>(null)
const yearListRef = ref<HTMLElement | null>(null)

const isMonthYearView = computed(() => mode.value === "monthYear")

const selectedIso = computed(() => {
  const parsed = parseIsoDate(props.modelValue)

  return parsed ? toIsoDate(parsed) : ""
})

const todayIso = computed(() => toIsoDate(new Date()))

const yesterdayIso = computed(() => {
  const yesterday = new Date()
  yesterday.setDate(yesterday.getDate() - 1)

  return toIsoDate(yesterday)
})

const monthLabels = computed(() =>
  Array.from({ length: 12 }, (_, month) =>
    new Intl.DateTimeFormat(locale.value, { month: "long" }).format(
      new Date(2024, month, 1),
    ),
  ),
)

const weekdayLabels = computed(() =>
  Array.from({ length: 7 }, (_, offset) =>
    new Intl.DateTimeFormat(locale.value, { weekday: "narrow" })
      .format(new Date(2024, 0, 1 + offset))
      .toUpperCase(),
  ),
)

const monthLabel = computed(
  () => monthLabels.value[viewDate.value.getMonth()] ?? "",
)

const yearOptions = computed(() => {
  const minYear = parseBoundYear(props.min) ?? 1900
  const maxYear = parseBoundYear(props.max) ?? 2100
  const viewYear = viewDate.value.getFullYear()
  const start = Math.min(minYear, viewYear)
  const end = Math.max(maxYear, viewYear)
  const years: number[] = []

  for (let year = start; year <= end; year += 1) {
    years.push(year)
  }

  return years
})

const displayValue = computed(() => {
  const parsed = parseIsoDate(props.modelValue)

  if (!parsed) {
    return ""
  }

  return new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }).format(parsed)
})

const triggerPlaceholder = computed(
  () => props.placeholder ?? t("common.datePicker.placeholder"),
)

type DayCell = {
  date: Date
  iso: string
  day: number
  isSelected: boolean
  isToday: boolean
  isDisabled: boolean
}

const calendarDays = computed<(DayCell | null)[]>(() => {
  const year = viewDate.value.getFullYear()
  const month = viewDate.value.getMonth()
  const firstDay = new Date(year, month, 1)
  const leading = (firstDay.getDay() + 6) % 7
  const daysInMonth = new Date(year, month + 1, 0).getDate()
  const cells: (DayCell | null)[] = []

  for (let index = 0; index < leading; index += 1) {
    cells.push(null)
  }

  for (let day = 1; day <= daysInMonth; day += 1) {
    const date = new Date(year, month, day)
    const iso = toIsoDate(date)

    cells.push({
      date,
      iso,
      day,
      isSelected: iso === selectedIso.value,
      isToday: iso === todayIso.value,
      isDisabled: isOutOfRange(iso),
    })
  }

  while (cells.length % 7 !== 0) {
    cells.push(null)
  }

  return cells
})

function parseBoundYear(value: string | undefined): number | undefined {
  if (!value || !ISO_DATE_PATTERN.test(value)) {
    return undefined
  }

  const year = Number(value.slice(0, 4))

  return Number.isFinite(year) && year > 0 ? year : undefined
}

function isOutOfRange(iso: string): boolean {
  if (props.min && iso < props.min) {
    return true
  }

  if (props.max && iso > props.max) {
    return true
  }

  return false
}

function formatFullDate(date: Date): string {
  return new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date)
}

function centerActiveItem(list: HTMLElement | null): void {
  if (!list) {
    return
  }

  const active = list.querySelector<HTMLElement>('[data-active="true"]')

  if (!active) {
    return
  }

  const listRect = list.getBoundingClientRect()
  const activeRect = active.getBoundingClientRect()
  list.scrollTop +=
    activeRect.top - listRect.top - (listRect.height - activeRect.height) / 2
}

function goToPreviousMonth(): void {
  viewDate.value = new Date(
    viewDate.value.getFullYear(),
    viewDate.value.getMonth() - 1,
    1,
  )
}

function goToNextMonth(): void {
  viewDate.value = new Date(
    viewDate.value.getFullYear(),
    viewDate.value.getMonth() + 1,
    1,
  )
}

function toggleMonthYearView(): void {
  if (isMonthYearView.value) {
    mode.value = "days"

    return
  }

  mode.value = "monthYear"

  void nextTick(() => {
    centerActiveItem(monthListRef.value)
    centerActiveItem(yearListRef.value)
  })
}

function selectMonth(month: number): void {
  viewDate.value = new Date(viewDate.value.getFullYear(), month, 1)
}

function selectYear(year: number): void {
  viewDate.value = new Date(year, viewDate.value.getMonth(), 1)
}

function selectDate(date: Date): void {
  emit("update:modelValue", toIsoDate(date))
  open.value = false
}

function selectToday(): void {
  if (isOutOfRange(todayIso.value)) {
    return
  }

  const today = new Date()
  viewDate.value = startOfMonth(today)
  emit("update:modelValue", todayIso.value)
  open.value = false
}

function selectYesterday(): void {
  if (isOutOfRange(yesterdayIso.value)) {
    return
  }

  const yesterday = new Date()
  yesterday.setDate(yesterday.getDate() - 1)
  viewDate.value = startOfMonth(yesterday)
  emit("update:modelValue", yesterdayIso.value)
  open.value = false
}

function handlePrimaryAction(): void {
  if (isMonthYearView.value) {
    mode.value = "days"

    return
  }

  open.value = false
}

watch(open, (isOpen) => {
  if (!isOpen) {
    return
  }

  viewDate.value = startOfMonth(parseIsoDate(props.modelValue) ?? new Date())
  mode.value = "days"
})

watch(
  () => props.modelValue,
  (value) => {
    const parsed = parseIsoDate(value)

    if (parsed) {
      viewDate.value = startOfMonth(parsed)
    }
  },
)
</script>

<template>
  <Popover v-model:open="open">
    <div :class="cn('flex items-center gap-1.5', props.class)">
      <PopoverTrigger as-child>
        <button
          v-bind="$attrs"
          :id="id"
          type="button"
          aria-haspopup="dialog"
          :aria-expanded="open"
          class="h-10 flex-1 min-w-0 rounded-md border border-input bg-background px-3 flex items-center justify-between gap-2 text-left font-body text-body-sm text-foreground tabular-nums transition-[color,box-shadow] outline-none hover:bg-secondary/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 disabled:cursor-not-allowed disabled:opacity-50"
        >
          <span
            :class="
              cn(
                'truncate',
                displayValue ? 'text-foreground' : 'text-muted-foreground',
              )
            "
          >
            {{ displayValue || triggerPlaceholder }}
          </span>
          <CalendarDays
            class="w-4 h-4 text-muted-foreground shrink-0"
            aria-hidden="true"
          />
        </button>
      </PopoverTrigger>
      <button
        type="button"
        class="h-10 px-3 rounded-md bg-secondary text-secondary-foreground font-label text-label-md hover:bg-muted shrink-0 disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="isOutOfRange(todayIso)"
        @click="selectToday"
      >
        {{ t("common.datePicker.today") }}
      </button>
    </div>
    <PopoverContent
      align="start"
      :aria-label="t('common.datePicker.selectDate')"
      class="w-72 rounded-xl border border-border bg-card text-card-foreground shadow-lg p-3.5 flex flex-col gap-3"
    >
      <div class="flex flex-col gap-3" @keydown.esc.stop="open = false">
        <header class="flex items-center justify-between gap-2">
          <button
            type="button"
            class="w-9 h-9 rounded-md border border-border bg-background text-foreground hover:bg-secondary inline-flex items-center justify-center shrink-0"
            :aria-label="t('common.datePicker.previousMonth')"
            @click="goToPreviousMonth"
          >
            <ChevronLeft class="w-4 h-4" aria-hidden="true" />
          </button>
          <button
            type="button"
            class="h-9 px-3 rounded-md hover:bg-secondary inline-flex items-center justify-center gap-1.5 font-label text-label-md text-foreground capitalize"
            :aria-label="t('common.datePicker.chooseMonthYear')"
            aria-haspopup="listbox"
            :aria-expanded="isMonthYearView"
            @click="toggleMonthYearView"
          >
            <span>{{ monthLabel }} {{ viewDate.getFullYear() }}</span>
            <ChevronDown
              :class="
                cn(
                  'w-4 h-4 text-muted-foreground shrink-0 transition-transform duration-150',
                  isMonthYearView ? 'rotate-180' : '',
                )
              "
              aria-hidden="true"
            />
          </button>
          <button
            type="button"
            class="w-9 h-9 rounded-md border border-border bg-background text-foreground hover:bg-secondary inline-flex items-center justify-center shrink-0"
            :aria-label="t('common.datePicker.nextMonth')"
            @click="goToNextMonth"
          >
            <ChevronRight class="w-4 h-4" aria-hidden="true" />
          </button>
        </header>

        <div v-if="!isMonthYearView" class="flex flex-col gap-2">
          <div
            class="grid grid-cols-7 gap-1 text-center font-caption text-caption text-muted-foreground"
          >
            <span v-for="(label, index) in weekdayLabels" :key="index">{{ label }}</span>
          </div>
          <div class="grid grid-cols-7 gap-1">
            <template
              v-for="(cell, index) in calendarDays"
              :key="cell ? cell.iso : `empty-${index}`"
            >
              <span v-if="!cell" class="h-9" />
              <button
                v-else
                type="button"
                class="h-9 rounded-md text-body-sm tabular-nums flex items-center justify-center transition-colors disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent"
                :disabled="cell.isDisabled"
                :aria-label="formatFullDate(cell.date)"
                :aria-current="cell.isToday ? 'date' : undefined"
                :aria-pressed="cell.isSelected"
                :class="
                  cell.isSelected
                    ? 'bg-primary text-primary-foreground font-label'
                    : cell.isToday
                      ? 'bg-secondary text-primary ring-1 ring-primary/40 font-label'
                      : 'text-foreground hover:bg-secondary font-body'
                "
                @click="selectDate(cell.date)"
              >
                {{ cell.day }}
              </button>
            </template>
          </div>
        </div>

        <div v-else class="grid grid-cols-2 gap-2">
          <div class="flex flex-col gap-1">
            <span class="px-2 font-caption text-caption text-muted-foreground">
              {{ t("common.datePicker.month") }}
            </span>
            <div
              ref="monthListRef"
              role="listbox"
              :aria-label="t('common.datePicker.chooseMonth')"
              class="max-h-48 overflow-y-auto rounded-lg border border-border bg-background p-1 flex flex-col gap-0.5"
            >
              <button
                v-for="(label, index) in monthLabels"
                :key="index"
                type="button"
                role="option"
                :aria-selected="index === viewDate.getMonth()"
                :data-active="index === viewDate.getMonth() ? 'true' : undefined"
                class="h-9 px-2.5 rounded-md text-left text-body-sm capitalize shrink-0"
                :class="
                  index === viewDate.getMonth()
                    ? 'bg-primary text-primary-foreground font-label'
                    : 'text-foreground hover:bg-secondary font-body'
                "
                @click="selectMonth(index)"
              >
                {{ label }}
              </button>
            </div>
          </div>
          <div class="flex flex-col gap-1">
            <span class="px-2 font-caption text-caption text-muted-foreground">
              {{ t("common.datePicker.year") }}
            </span>
            <div
              ref="yearListRef"
              role="listbox"
              :aria-label="t('common.datePicker.chooseYear')"
              class="max-h-48 overflow-y-auto rounded-lg border border-border bg-background p-1 flex flex-col gap-0.5"
            >
              <button
                v-for="year in yearOptions"
                :key="year"
                type="button"
                role="option"
                :aria-selected="year === viewDate.getFullYear()"
                :data-active="
                  year === viewDate.getFullYear() ? 'true' : undefined
                "
                class="h-9 px-2.5 rounded-md text-center text-body-sm tabular-nums shrink-0"
                :class="
                  year === viewDate.getFullYear()
                    ? 'bg-primary text-primary-foreground font-label'
                    : 'text-foreground hover:bg-secondary font-body'
                "
                @click="selectYear(year)"
              >
                {{ year }}
              </button>
            </div>
          </div>
        </div>

        <footer
          class="pt-2 border-t border-border flex items-center justify-between gap-2"
        >
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              class="h-8 px-2.5 rounded-md bg-secondary text-secondary-foreground font-caption text-caption hover:bg-muted disabled:cursor-not-allowed disabled:opacity-40"
              :disabled="isOutOfRange(todayIso)"
              @click="selectToday"
            >
              {{ t("common.datePicker.today") }}
            </button>
            <button
              type="button"
              class="h-8 px-2.5 rounded-md bg-secondary text-secondary-foreground font-caption text-caption hover:bg-muted disabled:cursor-not-allowed disabled:opacity-40"
              :disabled="isOutOfRange(yesterdayIso)"
              @click="selectYesterday"
            >
              {{ t("common.datePicker.yesterday") }}
            </button>
          </div>
          <button
            type="button"
            class="h-8 px-3 rounded-md bg-primary text-primary-foreground font-caption text-caption hover:bg-primary-hover"
            @click="handlePrimaryAction"
          >
            {{
              isMonthYearView
                ? t("common.datePicker.viewDays")
                : t("common.datePicker.done")
            }}
          </button>
        </footer>
      </div>
    </PopoverContent>
  </Popover>
</template>
