<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { computed, ref, watch } from "vue"
import { CalendarDays, ChevronLeft, ChevronRight } from "@lucide/vue"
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
const mode = ref<"days" | "months" | "years">("days")
const viewDate = ref<Date>(
  startOfMonth(parseIsoDate(props.modelValue) ?? new Date()),
)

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
    new Intl.DateTimeFormat(locale.value, { weekday: "short" }).format(
      new Date(2024, 0, 1 + offset),
    ),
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

function goToPreviousMonth(): void {
  mode.value = "days"
  viewDate.value = new Date(
    viewDate.value.getFullYear(),
    viewDate.value.getMonth() - 1,
    1,
  )
}

function goToNextMonth(): void {
  mode.value = "days"
  viewDate.value = new Date(
    viewDate.value.getFullYear(),
    viewDate.value.getMonth() + 1,
    1,
  )
}

function toggleMonths(): void {
  mode.value = mode.value === "months" ? "days" : "months"
}

function toggleYears(): void {
  mode.value = mode.value === "years" ? "days" : "years"
}

function selectMonth(month: number): void {
  viewDate.value = new Date(viewDate.value.getFullYear(), month, 1)
  mode.value = "days"
}

function selectYear(year: number): void {
  viewDate.value = new Date(year, viewDate.value.getMonth(), 1)
  mode.value = "days"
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
}

function selectYesterday(): void {
  if (isOutOfRange(yesterdayIso.value)) {
    return
  }

  const yesterday = new Date()
  yesterday.setDate(yesterday.getDate() - 1)
  viewDate.value = startOfMonth(yesterday)
  emit("update:modelValue", yesterdayIso.value)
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
    <PopoverTrigger as-child>
      <button
        v-bind="$attrs"
        :id="id"
        type="button"
        aria-haspopup="dialog"
        :aria-expanded="open"
        :class="
          cn(
            'flex h-10 w-full min-w-0 items-center justify-between gap-2 rounded-md border border-input bg-background px-3 py-1 text-left font-body text-body-sm transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 disabled:cursor-not-allowed disabled:opacity-50',
            props.class,
          )
        "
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
          class="size-4 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
      </button>
    </PopoverTrigger>
    <PopoverContent
      align="start"
      class="w-72 rounded-xl border border-border bg-card text-card-foreground shadow-lg p-3.5"
    >
      <div class="flex flex-col gap-3" @keydown.esc.stop="open = false">
        <div class="flex items-center justify-between gap-1">
          <button
            type="button"
            class="inline-flex w-9 h-9 items-center justify-center rounded-md border border-border bg-background hover:bg-secondary"
            :aria-label="t('common.datePicker.previousMonth')"
            @click="goToPreviousMonth"
          >
            <ChevronLeft class="size-4" aria-hidden="true" />
          </button>
          <div class="flex items-center gap-1">
            <button
              type="button"
              class="h-8 rounded-md px-2 font-label text-label-md text-foreground hover:bg-secondary"
              :aria-label="t('common.datePicker.chooseMonth')"
              aria-haspopup="listbox"
              :aria-expanded="mode === 'months'"
              @click="toggleMonths"
            >
              {{ monthLabel }}
            </button>
            <button
              type="button"
              class="h-8 rounded-md px-2 font-label text-label-md text-foreground hover:bg-secondary"
              :aria-label="t('common.datePicker.chooseYear')"
              aria-haspopup="listbox"
              :aria-expanded="mode === 'years'"
              @click="toggleYears"
            >
              {{ viewDate.getFullYear() }}
            </button>
          </div>
          <button
            type="button"
            class="inline-flex w-9 h-9 items-center justify-center rounded-md border border-border bg-background hover:bg-secondary"
            :aria-label="t('common.datePicker.nextMonth')"
            @click="goToNextMonth"
          >
            <ChevronRight class="size-4" aria-hidden="true" />
          </button>
        </div>

        <div
          v-if="mode === 'months'"
          role="listbox"
          :aria-label="t('common.datePicker.chooseMonth')"
          class="grid max-h-48 grid-cols-3 gap-1 overflow-y-auto rounded-lg border border-border bg-background p-1"
        >
          <button
            v-for="(label, index) in monthLabels"
            :key="index"
            type="button"
            role="option"
            :aria-selected="index === viewDate.getMonth()"
            :class="
              cn(
                'h-8 rounded-md px-2 font-caption text-caption text-foreground hover:bg-secondary',
                index === viewDate.getMonth()
                  ? 'bg-secondary text-primary font-label'
                  : '',
              )
            "
            @click="selectMonth(index)"
          >
            {{ label }}
          </button>
        </div>

        <div
          v-else-if="mode === 'years'"
          role="listbox"
          :aria-label="t('common.datePicker.chooseYear')"
          class="flex max-h-48 flex-col gap-0.5 overflow-y-auto rounded-lg border border-border bg-background p-1"
        >
          <button
            v-for="year in yearOptions"
            :key="year"
            type="button"
            role="option"
            :aria-selected="year === viewDate.getFullYear()"
            :class="
              cn(
                'flex h-8 w-full items-center justify-center rounded-md px-2 font-caption text-caption text-foreground hover:bg-secondary',
                year === viewDate.getFullYear()
                  ? 'bg-secondary text-primary font-label'
                  : '',
              )
            "
            @click="selectYear(year)"
          >
            {{ year }}
          </button>
        </div>

        <div v-else>
          <div class="grid grid-cols-7 gap-1">
            <span
              v-for="label in weekdayLabels"
              :key="label"
              class="flex h-8 items-center justify-center font-caption text-caption text-muted-foreground"
            >
              {{ label }}
            </span>
          </div>
          <div class="mt-1 grid grid-cols-7 gap-1">
            <template
              v-for="(cell, index) in calendarDays"
              :key="cell ? cell.iso : `empty-${index}`"
            >
              <span v-if="!cell" class="h-8 w-full" />
              <button
                v-else
                type="button"
                :disabled="cell.isDisabled"
                :aria-label="formatFullDate(cell.date)"
                :aria-current="cell.isToday ? 'date' : undefined"
                :aria-pressed="cell.isSelected"
                :class="
                  cn(
                    'flex h-8 w-full items-center justify-center rounded-md font-body text-body-sm text-foreground transition-colors hover:bg-secondary disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent',
                    cell.isSelected
                      ? 'bg-primary text-primary-foreground font-label hover:bg-primary'
                      : cell.isToday
                        ? 'bg-secondary text-primary ring-1 ring-primary/40 font-label'
                        : '',
                  )
                "
                @click="selectDate(cell.date)"
              >
                {{ cell.day }}
              </button>
            </template>
          </div>
        </div>

        <div
          class="flex items-center justify-between gap-2 border-t border-border pt-3"
        >
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              class="h-8 px-2.5 rounded-md bg-secondary font-caption text-caption text-secondary-foreground hover:bg-muted disabled:cursor-not-allowed disabled:opacity-40"
              :disabled="isOutOfRange(todayIso)"
              @click="selectToday"
            >
              {{ t("common.datePicker.today") }}
            </button>
            <button
              type="button"
              class="h-8 px-2.5 rounded-md bg-secondary font-caption text-caption text-secondary-foreground hover:bg-muted disabled:cursor-not-allowed disabled:opacity-40"
              :disabled="isOutOfRange(yesterdayIso)"
              @click="selectYesterday"
            >
              {{ t("common.datePicker.yesterday") }}
            </button>
          </div>
          <button
            type="button"
            class="h-8 px-3 rounded-md bg-primary text-primary-foreground font-caption hover:bg-primary-hover"
            @click="open = false"
          >
            {{ t("common.datePicker.done") }}
          </button>
        </div>
      </div>
    </PopoverContent>
  </Popover>
</template>
