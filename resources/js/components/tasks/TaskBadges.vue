<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Badge } from '@/components/ui/badge';
import {
    formatRecurrence,
    incidentSeverityLabel,
    maintenanceTypeLabel,
    occurrenceStatusLabel,
    operationalStatusLabel,
    taskCategoryLabel,
    taskKindLabel,
    taskPriorityLabel,
    taskResultLabel,
    taskStateLabel,
} from '@/lib/tasks';

const props = withDefaults(
    defineProps<{
        kind?: string | null;
        category?: string | null;
        priority?: string | null;
        recurrenceFrequency?: string | null;
        recurrenceInterval?: number | null;
        recurrenceWeekdays?: number[] | null;
        rotation?: boolean;
        missingConsumable?: boolean;
        isRoutine?: boolean;
        showKind?: boolean;
        showPriority?: boolean;
        maintenanceType?: string | null;
        state?: string | null;
        status?: string | null;
        result?: string | null;
        severity?: string | null;
        operationalStatus?: string | null;
        routineLabel?: string | null;
    }>(),
    {
        kind: null,
        category: null,
        priority: null,
        recurrenceFrequency: null,
        recurrenceInterval: null,
        recurrenceWeekdays: null,
        rotation: false,
        missingConsumable: false,
        isRoutine: false,
        showKind: false,
        showPriority: false,
        maintenanceType: null,
        state: null,
        status: null,
        result: null,
        severity: null,
        operationalStatus: null,
        routineLabel: null,
    },
);

const { t, locale } = useI18n();

const priorityClass = computed(() => {
    if (props.priority === 'high') {
        return 'bg-secondary text-destructive';
    }

    if (props.priority === 'low') {
        return 'bg-muted text-muted-foreground';
    }

    return 'bg-secondary text-secondary-foreground';
});

const recurrenceText = computed(() =>
    formatRecurrence(
        t,
        locale.value,
        props.recurrenceFrequency,
        props.recurrenceInterval,
        props.recurrenceWeekdays,
    ),
);
</script>

<template>
    <div class="flex flex-wrap items-center gap-1.5">
        <Badge
            v-if="category"
            variant="secondary"
            class="bg-accent text-accent-foreground"
        >
            {{ taskCategoryLabel(t, category) }}
        </Badge>
        <Badge
            v-if="showKind && kind"
            variant="outline"
            :class="
                kind === 'maintenance'
                    ? 'text-warning-foreground'
                    : kind === 'routine'
                      ? 'text-primary'
                      : ''
            "
        >
            {{ taskKindLabel(t, kind) }}
        </Badge>
        <Badge
            v-if="showPriority && priority"
            variant="secondary"
            :class="priorityClass"
        >
            {{ taskPriorityLabel(t, priority) }}
        </Badge>
        <Badge v-if="maintenanceType" variant="outline">
            {{ maintenanceTypeLabel(t, maintenanceType) }}
        </Badge>
        <Badge v-if="recurrenceText" variant="outline">
            {{ recurrenceText }}
        </Badge>
        <Badge v-if="rotation" variant="outline">
            {{ t('tasks.badges.rotation') }}
        </Badge>
        <Badge
            v-if="missingConsumable"
            variant="secondary"
            class="text-warning-foreground"
        >
            {{ t('tasks.badges.missingConsumable') }}
        </Badge>
        <Badge v-if="isRoutine || routineLabel" variant="secondary">
            {{ routineLabel ?? t('tasks.badges.routine') }}
        </Badge>
        <Badge v-if="state" variant="outline">
            {{ taskStateLabel(t, state) }}
        </Badge>
        <Badge v-if="status" variant="outline">
            {{ occurrenceStatusLabel(t, status) }}
        </Badge>
        <Badge
            v-if="result"
            :variant="result === 'incorrect' ? 'destructive' : 'secondary'"
            :class="
                result === 'correct'
                    ? 'bg-accent text-accent-foreground'
                    : result === 'with_incidents'
                      ? 'text-warning-foreground'
                      : ''
            "
        >
            {{ taskResultLabel(t, result) }}
        </Badge>
        <Badge
            v-if="severity"
            variant="secondary"
            :class="
                severity === 'critical' || severity === 'high'
                    ? 'text-destructive'
                    : severity === 'medium'
                      ? 'text-warning-foreground'
                      : 'text-secondary-foreground'
            "
        >
            {{ incidentSeverityLabel(t, severity) }}
        </Badge>
        <Badge v-if="operationalStatus" variant="outline">
            {{ operationalStatusLabel(t, operationalStatus) }}
        </Badge>
    </div>
</template>
