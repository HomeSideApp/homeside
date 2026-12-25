<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, CircleAlert } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { inventoryUrl, locationIcon } from '@/lib/inventory';
import type { InventoryLocation, InventoryLocationDetail } from '@/types';

const props = defineProps<{
    open: boolean;
    householdId: string;
    location: InventoryLocation | InventoryLocationDetail | null;
    locations: InventoryLocation[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    moved: [];
}>();

const { t } = useI18n();

const step = ref<'select' | 'confirm'>('select');
const selectedId = ref('');

const moveUrl = computed(() =>
    props.location
        ? inventoryUrl(props.householdId, `locations/${props.location.id}/move`)
        : '',
);

const form = useForm('post', moveUrl.value, {
    parent_id: '',
});
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

type DestinationOption = {
    location: InventoryLocation;
    compatible: boolean;
    reason: string | null;
};

function isDescendant(candidate: InventoryLocation): boolean {
    if (!props.location) {
        return false;
    }

    const locationPath = props.location.path.endsWith('/')
        ? props.location.path
        : `${props.location.path}/`;

    return (
        candidate.id !== props.location.id &&
        candidate.path.startsWith(locationPath)
    );
}

const destinationOptions = computed<DestinationOption[]>(() => {
    if (!props.location) {
        return [];
    }

    return props.locations.map((candidate) => {
        if (candidate.id === props.location?.id) {
            return {
                location: candidate,
                compatible: false,
                reason: t('inventory.moveLocation.cannotSelf'),
            };
        }

        if (isDescendant(candidate)) {
            return {
                location: candidate,
                compatible: false,
                reason: t('inventory.moveLocation.cannotDescendant'),
            };
        }

        if (candidate.id === props.location?.parent_id) {
            return {
                location: candidate,
                compatible: false,
                reason: t('inventory.moveLocation.currentParent'),
            };
        }

        return { location: candidate, compatible: true, reason: null };
    });
});

const selectedOption = computed(
    () =>
        destinationOptions.value.find(
            (option) => option.location.id === selectedId.value,
        ) ?? null,
);

const newRoute = computed(() => {
    if (!props.location) {
        return [];
    }

    const targetNames = selectedOption.value?.location.breadcrumb_names ?? [];

    return [...targetNames, props.location.name];
});

const currentRoute = computed(() => {
    if (!props.location) {
        return [];
    }

    if (props.location.breadcrumb_names.length > 0) {
        return props.location.breadcrumb_names;
    }

    return [props.location.name];
});

function reset(): void {
    step.value = 'select';
    selectedId.value = '';
    form.clearErrors();
    form.parent_id = '';

    if (moveUrl.value !== '') {
        form.withPrecognition('post', moveUrl.value);
    }
}

watch(
    () => [props.open, props.location?.id] as const,
    ([open]) => {
        if (open) {
            reset();
        }
    },
    { immediate: true },
);

function close(): void {
    emit('update:open', false);
}

function selectDestination(option: DestinationOption): void {
    if (!option.compatible) {
        return;
    }

    selectedId.value = option.location.id;
    form.parent_id = option.location.id;
    form.clearErrors('parent_id');
}

function continueToConfirm(): void {
    if (!selectedId.value) {
        form.setError(
            'parent_id',
            t('inventory.moveLocation.selectDestination'),
        );

        return;
    }

    step.value = 'confirm';
}

function confirmMove(): void {
    if (!selectedId.value) {
        return;
    }

    form.parent_id = selectedId.value;
    form.post(moveUrl.value, {
        preserveScroll: true,
        onSuccess: () => {
            emit('moved');
            close();
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{
                        step === 'confirm'
                            ? t('inventory.moveLocation.confirmTitle')
                            : t('inventory.moveLocation.title')
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        step === 'confirm'
                            ? t('inventory.moveLocation.confirmDescription', {
                                  name: location?.name ?? '',
                                  items: location?.items_count ?? 0,
                                  children: location?.children_count ?? 0,
                              })
                            : t('inventory.moveLocation.description')
                    }}
                </DialogDescription>
            </DialogHeader>

            <template v-if="step === 'select' && location">
                <div
                    class="rounded-md border border-border bg-secondary/30 p-3"
                >
                    <p class="font-caption text-caption text-muted-foreground">
                        {{ t('inventory.moveLocation.moving') }}
                    </p>
                    <div class="mt-1 flex items-center gap-2">
                        <component
                            :is="locationIcon(location.type)"
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="font-label text-label-md text-foreground">
                            {{ location.name }}
                        </span>
                    </div>
                    <p
                        class="mt-1 font-caption text-caption text-muted-foreground"
                    >
                        {{
                            t('inventory.moveLocation.contentsSummary', {
                                items: location.items_count,
                                children: location.children_count,
                            })
                        }}
                    </p>
                </div>

                <p class="font-body text-body-sm text-muted-foreground">
                    {{
                        t('inventory.moveLocation.warning', {
                            items: location.items_count,
                            children: location.children_count,
                        })
                    }}
                </p>

                <div class="grid gap-2">
                    <p class="font-label text-label-md text-foreground">
                        {{ t('inventory.moveLocation.destination') }}
                    </p>
                    <div
                        class="flex max-h-64 flex-col gap-1.5 overflow-y-auto pr-1"
                        role="radiogroup"
                    >
                        <button
                            v-for="option in destinationOptions"
                            :key="option.location.id"
                            type="button"
                            role="radio"
                            :aria-checked="selectedId === option.location.id"
                            :disabled="!option.compatible"
                            class="flex items-start justify-between gap-3 rounded-md border px-3 py-2.5 text-left transition-colors disabled:cursor-not-allowed disabled:opacity-60"
                            :class="
                                selectedId === option.location.id
                                    ? 'border-primary bg-secondary/60'
                                    : 'border-border bg-background hover:bg-secondary/40'
                            "
                            @click="selectDestination(option)"
                        >
                            <span class="min-w-0">
                                <span
                                    class="block truncate font-label text-label-md text-foreground"
                                >
                                    {{ option.location.name }}
                                </span>
                                <span
                                    class="block truncate font-caption text-caption text-muted-foreground"
                                >
                                    {{
                                        option.location.breadcrumb_names.join(
                                            ' > ',
                                        )
                                    }}
                                </span>
                                <span
                                    v-if="option.reason"
                                    class="mt-0.5 block font-caption text-caption text-muted-foreground"
                                >
                                    {{ option.reason }}
                                </span>
                            </span>
                            <Badge
                                v-if="option.compatible"
                                variant="secondary"
                                class="shrink-0 bg-accent text-accent-foreground"
                            >
                                <CheckCircle2 aria-hidden="true" />
                                {{ t('inventory.moveLocation.compatible') }}
                            </Badge>
                            <Badge v-else variant="outline" class="shrink-0">
                                <CircleAlert aria-hidden="true" />
                                {{ t('inventory.moveLocation.incompatible') }}
                            </Badge>
                        </button>
                    </div>
                    <InputError :message="form.errors.parent_id" />
                    <InputError :message="errors.location" />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="close"
                    >
                        {{ t('inventory.moveLocation.cancel') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="!selectedId || form.processing"
                        @click="continueToConfirm"
                    >
                        {{ t('inventory.moveLocation.confirm') }}
                    </Button>
                </DialogFooter>
            </template>

            <template v-else-if="step === 'confirm' && location">
                <div
                    class="grid gap-2 rounded-md border border-border bg-secondary/30 p-4"
                >
                    <div class="flex flex-col gap-1">
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.moveLocation.currentRoute') }}
                        </span>
                        <span class="font-body text-body-sm text-foreground">
                            {{ currentRoute.join(' > ') }}
                        </span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <span
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('inventory.moveLocation.newRoute') }}
                        </span>
                        <span class="font-body text-body-sm text-foreground">
                            {{ newRoute.join(' > ') }}
                        </span>
                    </div>
                    <div
                        class="grid grid-cols-2 gap-2 border-t border-border pt-2"
                    >
                        <div>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t('inventory.moveLocation.affectedObjects')
                                }}
                            </p>
                            <p class="font-label text-label-md text-foreground">
                                {{ location.items_count }}
                            </p>
                        </div>
                        <div>
                            <p
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{
                                    t(
                                        'inventory.moveLocation.affectedSublocations',
                                    )
                                }}
                            </p>
                            <p class="font-label text-label-md text-foreground">
                                {{ location.children_count }}
                            </p>
                        </div>
                    </div>
                </div>

                <InputError :message="form.errors.parent_id" />
                <InputError :message="errors.location" />

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                        @click="step = 'select'"
                    >
                        <ArrowLeft aria-hidden="true" />
                        {{ t('inventory.moveLocation.back') }}
                    </Button>
                    <Button
                        type="button"
                        :disabled="form.processing"
                        @click="confirmMove"
                    >
                        {{
                            form.processing
                                ? t('inventory.moveLocation.movingNow')
                                : t('inventory.moveLocation.confirmMove')
                        }}
                    </Button>
                </DialogFooter>
            </template>
        </DialogContent>
    </Dialog>
</template>
