<script setup lang="ts">
import { Head, Link, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import {
    BookUser,
    Bot,
    Copy,
    Mail,
    Settings,
    Trash2,
    UserPlus,
    X,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import MemberList from '@/components/households/MemberList.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useAuthorization } from '@/composables/useAuthorization';
import { destroy } from '@/routes/households';

const page = usePage();
const { d, t } = useI18n();

type PendingInvitation = {
    id: string;
    email: string;
    status: string;
    status_label: string;
    expires_at: string;
    created_at: string;
};

type HouseholdData = {
    id: string;
    name: string;
    invite_code?: string;
    members: Array<{
        id: string;
        role: string;
        joined_at: string;
        user: { id: string; name: string; email: string };
        contact?: {
            display_name: string;
            avatar_url: string | null;
            email: string | null;
            phone: string | null;
            labels: Array<{ id: string; name: string }>;
        } | null;
    }>;
    pending_invitations: PendingInvitation[];
    created_by: string;
    owner_id: string;
};

const props = defineProps<{
    household: HouseholdData;
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'nav.households', href: '/households' },
            {
                title: props.household.name,
                href: `/households/${props.household.id}`,
            },
        ],
    });
});

function cancelInvitation(invitationId: string) {
    router.delete(`/households/invitations/${invitationId}`);
}

const { can } = useAuthorization();
const currentUserId = computed(() => (page.props.auth.user as any)?.id);
const isAdmin = computed(() =>
    props.household.members.some(
        (m) => m.user.id === currentUserId.value && m.role === 'admin',
    ),
);
const inviteCodeCopied = ref(false);

function copyInviteCode() {
    if (props.household.invite_code) {
        navigator.clipboard.writeText(props.household.invite_code);
        inviteCodeCopied.value = true;
        setTimeout(() => {
            inviteCodeCopied.value = false;
        }, 2000);
    }
}

const showDeleteDialog = ref(false);
const deleting = ref(false);

function deleteHousehold() {
    deleting.value = true;
    router.delete(destroy.url(props.household.id), {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
}
</script>

<template>
    <Head :title="household.name" />

    <div class="flex flex-col gap-6 px-8 py-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <Heading
                variant="small"
                :title="household.name"
                :description="t('households.show.details')"
            />
            <TooltipProvider>
                <div class="flex items-center gap-2">
                    <Tooltip v-if="can('contacts.view')">
                        <TooltipTrigger as-child>
                            <Button variant="outline" size="icon-sm" as-child>
                                <Link
                                    :href="`/households/${household.id}/contacts`"
                                    :aria-label="t('households.show.contacts')"
                                >
                                    <BookUser aria-hidden="true" />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>{{
                            t('households.show.contacts')
                        }}</TooltipContent>
                    </Tooltip>
                    <Tooltip v-if="isAdmin">
                        <TooltipTrigger as-child>
                            <Button variant="outline" size="icon-sm" as-child>
                                <Link
                                    :href="`/households/${household.id}/settings/edit`"
                                    :aria-label="t('households.show.settings')"
                                >
                                    <Settings aria-hidden="true" />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>{{
                            t('households.show.settings')
                        }}</TooltipContent>
                    </Tooltip>
                    <Tooltip v-if="isAdmin">
                        <TooltipTrigger as-child>
                            <Button variant="outline" size="icon-sm" as-child>
                                <Link
                                    :href="`/households/${household.id}/settings/ai-providers`"
                                    :aria-label="
                                        t('households.show.aiSettings')
                                    "
                                >
                                    <Bot aria-hidden="true" />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>{{
                            t('households.show.aiSettings')
                        }}</TooltipContent>
                    </Tooltip>
                    <Tooltip v-if="household.owner_id === currentUserId">
                        <TooltipTrigger as-child>
                            <Button
                                variant="destructive"
                                size="icon-sm"
                                :aria-label="t('households.show.delete')"
                                @click="showDeleteDialog = true"
                            >
                                <Trash2 aria-hidden="true" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>{{
                            t('households.show.delete')
                        }}</TooltipContent>
                    </Tooltip>
                </div>
            </TooltipProvider>
        </div>

        <div
            v-if="isAdmin && household.invite_code"
            class="rounded-lg border bg-muted/50 p-4"
        >
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium">
                        {{ t('households.show.inviteCode') }}
                    </p>
                    <p class="font-mono text-lg">{{ household.invite_code }}</p>
                </div>
                <TooltipProvider>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button
                                variant="outline"
                                size="icon-sm"
                                :aria-label="
                                    inviteCodeCopied
                                        ? t('households.show.copied')
                                        : t('households.show.copy')
                                "
                                @click="copyInviteCode"
                            >
                                <Copy aria-hidden="true" />
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>{{
                            inviteCodeCopied
                                ? t('households.show.copied')
                                : t('households.show.copy')
                        }}</TooltipContent>
                    </Tooltip>
                    <span role="status" class="text-xs text-muted-foreground">{{
                        inviteCodeCopied ? t('households.show.copied') : ''
                    }}</span>
                </TooltipProvider>
            </div>
        </div>

        <Separator />

        <div>
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-lg font-medium">
                    {{ t('households.show.members') }}
                </h3>
                <Button v-if="isAdmin" variant="outline" size="sm" as-child>
                    <Link
                        :href="`/households/${household.id}/settings/edit#invitations`"
                    >
                        <UserPlus aria-hidden="true" />
                        {{ t('households.invite.trigger') }}
                    </Link>
                </Button>
            </div>
            <MemberList
                :members="household.members"
                :current-user-id="currentUserId"
                :household-id="household.id"
                :is-admin="isAdmin"
                :owner-id="household.owner_id"
            />

            <div
                v-if="
                    household.pending_invitations &&
                    household.pending_invitations.length > 0
                "
                class="mt-6"
            >
                <h4 class="mb-3 text-sm font-medium text-muted-foreground">
                    {{ t('households.show.pendingInvitations') }}
                </h4>
                <div class="grid gap-2">
                    <Card
                        v-for="invitation in household.pending_invitations"
                        :key="invitation.id"
                        class="border-dashed"
                    >
                        <CardContent
                            class="flex items-center justify-between py-3"
                        >
                            <div class="flex items-center gap-3">
                                <Mail class="size-4 text-muted-foreground" />
                                <div>
                                    <p class="text-sm font-medium">
                                        {{ invitation.email }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            t('households.show.expiresAt', {
                                                date: d(
                                                    new Date(
                                                        invitation.expires_at,
                                                    ),
                                                    'short',
                                                ),
                                            })
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <Badge variant="secondary">{{
                                    invitation.status_label
                                }}</Badge>
                                <TooltipProvider v-if="isAdmin">
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                :aria-label="`${t('households.show.cancelInvitation')}: ${invitation.email}`"
                                                @click="
                                                    cancelInvitation(
                                                        invitation.id,
                                                    )
                                                "
                                            >
                                                <X aria-hidden="true" />
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent>{{
                                            t(
                                                'households.show.cancelInvitation',
                                            )
                                        }}</TooltipContent>
                                    </Tooltip>
                                </TooltipProvider>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </div>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="t('households.show.deleteTitle')"
        :description="t('households.show.deleteDescription')"
        :processing="deleting"
        @update:open="showDeleteDialog = $event"
        @confirm="deleteHousehold"
    />
</template>
