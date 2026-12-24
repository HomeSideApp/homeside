<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { AlertTriangle, SlidersHorizontal, UserMinus } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    HOUSEHOLD_AREAS,
    HOUSEHOLD_ACCESS_LEVELS,
    memberModuleAccess,
} from '@/components/households/memberAccess';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { remove } from '@/routes/households';
import { permissions } from '@/routes/households/members';
import { transfer } from '@/routes/households/ownership';
import type {
    HouseholdAccessLevel,
    HouseholdAccessProfile,
    HouseholdArea,
    HouseholdModuleAccess,
} from '@/types/household-access';

/**
 * Contact summary of the member resolved from the viewer's address book.
 */
type MemberContact = {
    display_name: string;
    avatar_url: string | null;
    email: string | null;
    phone: string | null;
    labels: Array<{ id: string; name: string }>;
};

type Member = {
    id: string;
    role: string;
    is_customized?: boolean;
    access_profile?: HouseholdAccessProfile;
    module_access?: HouseholdModuleAccess;
    joined_at: string;
    user: {
        id: string;
        name: string;
        email: string;
    };
    contact?: MemberContact | null;
};

const props = defineProps<{
    members: Member[];
    currentUserId: string;
    householdId: string;
    isAdmin: boolean;
    ownerId?: string;
    hasOpenSettlementExpenses?: boolean;
}>();

const { t } = useI18n();
const page = usePage();

const showRemoveDialog = ref(false);
const removing = ref(false);
const memberToRemove = ref<Member | null>(null);
const expandedMemberId = ref<string | null>(null);

const accessDefaults = computed(() => page.props.householdAccessDefaults);

function openRemoveDialog(member: Member): void {
    memberToRemove.value = member;
    showRemoveDialog.value = true;
}

function confirmRemove(): void {
    if (!memberToRemove.value) {
        return;
    }

    const member = memberToRemove.value;
    removing.value = true;

    router.delete(
        remove.url({ household: props.householdId, member: member.id }),
        {
            preserveScroll: true,
            onFinish: () => {
                removing.value = false;
                showRemoveDialog.value = false;
                memberToRemove.value = null;
            },
        },
    );
}

function updateRole(member: Member, value: unknown): void {
    if (value !== 'admin' && value !== 'member') {
        return;
    }

    if (member.role === value) {
        return;
    }

    router.patch(
        permissions.url({
            household: props.householdId,
            member: member.id,
        }),
        { access_profile: value },
        { preserveScroll: true },
    );
}

function accessFor(member: Member): HouseholdModuleAccess {
    return memberModuleAccess(member, accessDefaults.value);
}

function permissionChips(member: Member): Array<{
    area: HouseholdArea;
    level: HouseholdAccessLevel;
    label: string;
    muted: boolean;
}> {
    const access = accessFor(member);

    return HOUSEHOLD_AREAS.map((area) => ({
        area,
        level: access[area],
        label: t('households.members.permissionChip', {
            area: t(`households.access.areas.${area}`),
            level: t(`households.access.levels.${access[area]}`),
        }),
        muted: access[area] === 'none',
    }));
}

function isExpanded(member: Member): boolean {
    return expandedMemberId.value === member.id;
}

function togglePermissions(member: Member): void {
    expandedMemberId.value = isExpanded(member) ? null : member.id;
}

function updateModuleAccess(
    member: Member,
    area: HouseholdArea,
    value: unknown,
): void {
    if (value !== 'none' && value !== 'read' && value !== 'write') {
        return;
    }

    const moduleAccess: HouseholdModuleAccess = {
        ...accessFor(member),
        [area]: value,
    };

    router.patch(
        permissions.url({
            household: props.householdId,
            member: member.id,
        }),
        { module_access: moduleAccess },
        { preserveScroll: true },
    );
}

function profileLabel(member: Member): string {
    return member.is_customized
        ? t('households.access.customized')
        : t(
              'households.access.profiles.' +
                  (member.access_profile ??
                      (member.role === 'admin' ? 'admin' : 'member')),
          );
}
</script>

<template>
    <ul class="flex flex-col divide-y divide-border">
        <li
            v-for="member in members"
            :key="member.id"
            class="flex flex-col gap-3 py-3.5 first:pt-0 last:pb-0"
        >
            <div class="flex items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <Avatar class="size-10 shrink-0">
                        <AvatarImage
                            v-if="member.contact?.avatar_url"
                            :src="member.contact.avatar_url"
                            :alt="member.user.name"
                        />
                        <AvatarFallback>
                            {{ member.user.name.charAt(0).toUpperCase() }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="min-w-0">
                        <p
                            class="truncate font-label text-label-md text-foreground"
                        >
                            {{ member.user.name }}
                            <span
                                v-if="
                                    member.contact &&
                                    member.contact.display_name &&
                                    member.contact.display_name !==
                                        member.user.name
                                "
                                class="font-caption text-caption font-normal text-muted-foreground"
                            >
                                · {{ member.contact.display_name }}
                            </span>
                        </p>
                        <p
                            class="truncate font-caption text-caption text-muted-foreground"
                        >
                            {{ member.contact?.email ?? member.user.email }}
                        </p>
                        <p
                            v-if="member.contact?.phone"
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ member.contact.phone }}
                        </p>
                        <div
                            v-if="member.contact?.labels.length"
                            class="mt-1 flex flex-wrap gap-1"
                        >
                            <Badge
                                v-for="label in member.contact.labels"
                                :key="label.id"
                                variant="outline"
                                class="px-1.5 py-0 text-[10px]"
                            >
                                {{ label.name }}
                            </Badge>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Badge v-if="member.user.id === ownerId">
                        {{ t('households.access.owner') }}
                    </Badge>

                    <Select
                        v-if="isAdmin && member.user.id !== ownerId"
                        :model-value="member.role"
                        @update:model-value="
                            (value) => updateRole(member, value)
                        "
                    >
                        <SelectTrigger
                            class="h-10 w-32"
                            :aria-label="
                                t('households.members.roleLabel', {
                                    name: member.user.name,
                                })
                            "
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="member">
                                {{ t('households.members.member') }}
                            </SelectItem>
                            <SelectItem value="admin">
                                {{ t('households.members.admin') }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <Badge
                        v-else
                        :variant="
                            member.role === 'admin' ? 'default' : 'secondary'
                        "
                    >
                        {{
                            member.role === 'admin'
                                ? t('households.members.admin')
                                : t('households.members.member')
                        }}
                    </Badge>

                    <Button
                        v-if="isAdmin && member.role !== 'admin'"
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-10 px-3 font-caption text-caption"
                        :aria-expanded="isExpanded(member)"
                        :aria-label="
                            t('households.members.editPermissionsLabel', {
                                name: member.user.name,
                            })
                        "
                        @click="togglePermissions(member)"
                    >
                        <SlidersHorizontal
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        <span class="hidden sm:inline">
                            {{ t('households.members.editPermissions') }}
                        </span>
                    </Button>

                    <AlertDialog
                        v-if="
                            isAdmin &&
                            currentUserId === ownerId &&
                            member.role === 'admin' &&
                            member.user.id !== ownerId
                        "
                    >
                        <AlertDialogTrigger as-child>
                            <Button variant="outline" size="sm">
                                {{ t('households.access.transfer') }}
                            </Button>
                        </AlertDialogTrigger>
                        <AlertDialogContent>
                            <AlertDialogHeader>
                                <AlertDialogTitle>
                                    {{ t('households.access.transfer') }}
                                </AlertDialogTitle>
                                <AlertDialogDescription>
                                    {{
                                        t(
                                            'households.access.transferDescription',
                                        )
                                    }}
                                </AlertDialogDescription>
                            </AlertDialogHeader>
                            <AlertDialogFooter>
                                <AlertDialogCancel>
                                    {{ t('common.actions.cancel') }}
                                </AlertDialogCancel>
                                <AlertDialogAction
                                    @click="
                                        router.post(transfer.url(householdId), {
                                            member_id: member.id,
                                        })
                                    "
                                >
                                    {{ t('common.actions.confirm') }}
                                </AlertDialogAction>
                            </AlertDialogFooter>
                        </AlertDialogContent>
                    </AlertDialog>

                    <Button
                        v-if="isAdmin && member.user.id !== ownerId"
                        variant="outline"
                        size="icon"
                        class="size-10"
                        :aria-label="
                            t('households.members.removeLabel', {
                                name: member.user.name,
                            })
                        "
                        :title="t('households.members.deleteTitle')"
                        @click="openRemoveDialog(member)"
                    >
                        <UserMinus aria-hidden="true" />
                    </Button>
                </div>
            </div>

            <div
                class="flex flex-wrap items-center gap-1.5"
                style="padding-left: 3.25rem"
            >
                <Badge
                    v-if="member.role === 'admin'"
                    variant="secondary"
                    class="rounded px-2 py-0.5 font-caption text-caption font-normal"
                >
                    {{ t('households.members.fullAccess') }}
                </Badge>
                <template v-else>
                    <span
                        v-for="chip in permissionChips(member)"
                        :key="chip.area"
                        class="inline-flex items-center rounded px-2 py-0.5 font-caption text-caption"
                        :class="
                            chip.muted
                                ? 'bg-muted text-muted-foreground'
                                : 'bg-secondary text-secondary-foreground'
                        "
                    >
                        {{ chip.label }}
                    </span>
                </template>
                <span
                    v-if="member.user.id === currentUserId && !isAdmin"
                    class="sr-only"
                >
                    {{ profileLabel(member) }}
                </span>
            </div>

            <div
                v-if="isAdmin && member.role !== 'admin' && isExpanded(member)"
                class="flex flex-col gap-3 rounded-md border border-border bg-background p-4"
                style="margin-left: 3.25rem"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-caption text-foreground">
                        {{
                            t('households.members.permissionsTitle', {
                                name: member.user.name,
                            })
                        }}
                    </span>
                    <button
                        type="button"
                        class="font-caption text-caption text-muted-foreground hover:text-foreground"
                        @click="expandedMemberId = null"
                    >
                        {{ t('households.members.closePanel') }}
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label
                        v-for="area in HOUSEHOLD_AREAS"
                        :key="area"
                        class="flex flex-col gap-1"
                    >
                        <span class="font-label text-caption text-foreground">
                            {{ t(`households.access.areas.${area}`) }}
                        </span>
                        <Select
                            :model-value="accessFor(member)[area]"
                            @update:model-value="
                                (value) =>
                                    updateModuleAccess(member, area, value)
                            "
                        >
                            <SelectTrigger
                                size="sm"
                                :aria-label="`${t(`households.access.areas.${area}`)}: ${member.user.name}`"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="level in HOUSEHOLD_ACCESS_LEVELS"
                                    :key="level"
                                    :value="level"
                                >
                                    {{ t(`households.access.levels.${level}`) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </label>
                </div>
            </div>
        </li>
    </ul>

    <AlertDialog
        :open="showRemoveDialog"
        @update:open="showRemoveDialog = $event"
    >
        <AlertDialogContent class="gap-4 p-6">
            <AlertDialogHeader class="gap-1">
                <AlertDialogTitle>
                    {{ t('households.members.deleteTitle') }}
                </AlertDialogTitle>
                <AlertDialogDescription>
                    {{
                        t('households.members.deleteDescription', {
                            name: memberToRemove?.user.name,
                        })
                    }}
                </AlertDialogDescription>
                <div
                    v-if="hasOpenSettlementExpenses && memberToRemove"
                    role="note"
                    class="mt-2 flex items-start gap-2.5 rounded-md border border-warning/40 bg-secondary p-3 text-left"
                >
                    <AlertTriangle
                        class="mt-0.5 size-4 shrink-0 text-warning-foreground"
                        aria-hidden="true"
                    />
                    <p
                        class="font-caption text-caption text-pretty text-foreground"
                    >
                        {{
                            t('households.members.openSettlementWarning', {
                                name: memberToRemove.user.name,
                            })
                        }}
                    </p>
                </div>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel
                    variant="outline"
                    class="h-10 px-4"
                    :disabled="removing"
                >
                    {{ t('common.actions.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    class="h-10 bg-destructive px-4 text-destructive-foreground hover:bg-destructive hover:opacity-90"
                    :disabled="removing"
                    @click="confirmRemove"
                >
                    {{ t('households.members.removeConfirm') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
