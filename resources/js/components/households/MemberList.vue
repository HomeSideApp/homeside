<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { UserMinus } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MemberPermissionsDialog from '@/components/households/MemberPermissionsDialog.vue';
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
    HouseholdAccessProfile,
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
}>();

const { t } = useI18n();

const showRemoveDialog = ref(false);
const removing = ref(false);
const memberToRemove = ref<Member | null>(null);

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
            class="flex flex-col gap-3 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
        >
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
                                member.contact.display_name !== member.user.name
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

            <div
                class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end"
            >
                <Badge v-if="member.user.id === ownerId">
                    {{ t('households.access.owner') }}
                </Badge>
                <Badge
                    variant="secondary"
                    class="hidden sm:inline-flex"
                    :title="profileLabel(member)"
                >
                    {{ profileLabel(member) }}
                </Badge>

                <Select
                    v-if="isAdmin && member.user.id !== ownerId"
                    :model-value="member.role"
                    @update:model-value="(value) => updateRole(member, value)"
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
                    :variant="member.role === 'admin' ? 'default' : 'secondary'"
                >
                    {{
                        member.role === 'admin'
                            ? t('households.members.admin')
                            : t('households.members.member')
                    }}
                </Badge>

                <MemberPermissionsDialog
                    v-if="isAdmin"
                    :household-id="householdId"
                    :member="member"
                />

                <AlertDialog
                    v-if="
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
                                {{ t('households.access.transferDescription') }}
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
                    v-if="
                        member.user.id !== ownerId &&
                        (isAdmin || member.user.id === currentUserId)
                    "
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
        </li>
    </ul>

    <ConfirmDialog
        :open="showRemoveDialog"
        :title="t('households.members.deleteTitle')"
        :description="
            t('households.members.deleteDescription', {
                name: memberToRemove?.user.name,
            })
        "
        :processing="removing"
        @update:open="showRemoveDialog = $event"
        @confirm="confirmRemove"
    />
</template>
