<script setup lang="ts">
import {
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePage,
} from '@inertiajs/vue3';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Link as LinkIcon,
    Lock,
    LogOut,
    Mail,
    RefreshCw,
    SlidersHorizontal,
    Sparkles,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref, watchEffect } from 'vue';
import { useI18n } from 'vue-i18n';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import HouseholdAccessForm from '@/components/households/HouseholdAccessForm.vue';
import HouseholdInviteForm from '@/components/households/HouseholdInviteForm.vue';
import HouseholdModulesForm from '@/components/households/HouseholdModulesForm.vue';
import HouseholdSettingsForm from '@/components/households/HouseholdSettingsForm.vue';
import HouseholdTagsForm from '@/components/households/HouseholdTagsForm.vue';
import { HOUSEHOLD_AREAS } from '@/components/households/memberAccess';
import MemberList from '@/components/households/MemberList.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { destroy } from '@/routes/households';
import { cancel as cancelInvitationRoute } from '@/routes/households/invitations';
import {
    store as storeInviteLink,
    destroy as destroyInviteLink,
} from '@/routes/households/invite-links';
import type {
    HouseholdInvitation,
    HouseholdModule,
    HouseholdTag,
} from '@/types';
import type {
    HouseholdAccessProfile,
    HouseholdModuleAccess,
} from '@/types/household-access';

const { t, d, locale } = useI18n();

type WarningData = {
    module: string;
    module_label: string;
    missing_dependency: string;
    missing_dependency_label: string;
    message: string;
    severity: string;
    affected_features: string[];
};

type InviteLink = {
    id: string;
    token: string;
    url: string;
    access_profile?: HouseholdAccessProfile;
    module_access?: HouseholdModuleAccess;
    expires_at: string | null;
    max_uses: number | null;
    uses_count: number;
    revoked_at: string | null;
    created_at: string;
    usable: boolean;
};

type PendingInvitation = {
    id: string;
    email: string;
    status: string;
    status_label: string;
    expires_at: string;
    created_at: string;
};

const props = defineProps<{
    household: {
        id: string;
        name: string;
        description: string | null;
        color: string | null;
        icon: string | null;
        image_url: string | null;
        invite_code?: string;
        owner_id?: string;
        members?: Array<{
            id: string;
            role: string;
            is_customized?: boolean;
            access_profile?: HouseholdAccessProfile;
            module_access?: HouseholdModuleAccess;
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
        pending_invitations?: PendingInvitation[];
        use_own_ai?: boolean;
        ai_settings?: {
            use_own_ai?: boolean;
        } | null;
    };
    modules: HouseholdModule[];
    tags: HouseholdTag[];
    available_tags: HouseholdTag[];
    features: {
        available: Record<string, string>;
        unavailable: Record<string, string>;
    };
    warnings: WarningData[];
    default_split_type?: 'equal' | 'fixed' | 'percentage' | 'mixed';
    has_open_settlement_expenses?: boolean;
    invite_links?: InviteLink[];
    invitations?: HouseholdInvitation[];
    can_manage?: boolean;
    role?: 'admin' | 'member';
    ai_settings?: {
        use_own_ai?: boolean;
        allow_cloud_tickets?: boolean;
    } | null;
    use_own_ai?: boolean;
}>();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [
            { title: 'nav.households', href: '/households' },
            {
                title: props.household.name,
                href: `/households/${props.household.id}/settings/edit`,
            },
        ],
    });
});

const economyEnabled = computed(
    () =>
        props.modules.find((module) => module.module === 'economy')?.enabled ??
        false,
);

const householdUsesOwnAi = computed(
    () =>
        props.ai_settings?.use_own_ai ??
        props.household.ai_settings?.use_own_ai ??
        props.household.use_own_ai ??
        props.use_own_ai ??
        false,
);

const page = usePage();
const currentUserId = computed(() => (page.props.auth.user as any)?.id);
const currentMemberName = computed(
    () =>
        members.value.find((member) => member.user.id === currentUserId.value)
            ?.user.name ??
        (page.props.auth.user as any)?.name ??
        '',
);
const members = computed(() => props.household.members ?? []);
const isAdminMember = computed(() =>
    members.value.some(
        (member) =>
            member.user.id === currentUserId.value && member.role === 'admin',
    ),
);
const canManage = computed(() => props.can_manage ?? isAdminMember.value);
const isOwner = computed(
    () =>
        props.household.owner_id !== undefined &&
        props.household.owner_id === currentUserId.value,
);
const adminCount = computed(
    () => members.value.filter((member) => member.role === 'admin').length,
);
const isSoleAdminWithOthers = computed(
    () => canManage.value && adminCount.value === 1 && members.value.length > 1,
);

const invitations = computed<HouseholdInvitation[]>(() => {
    if (props.invitations) {
        return props.invitations;
    }

    return (props.household.pending_invitations ?? []).map((invitation) => ({
        id: invitation.id,
        email: invitation.email,
        status: 'pending',
        status_label: invitation.status_label,
        access_profile: 'member',
        module_access: { ...page.props.householdAccessDefaults.member },
        expires_at: invitation.expires_at,
        accepted_at: null,
        created_at: invitation.created_at,
    }));
});

const flashWarnings = computed(
    () => (page.props.flash as any)?.warnings as WarningData[] | undefined,
);

const form = useForm('post', `/households/${props.household.id}/settings`, {
    name: props.household.name,
    description: props.household.description || '',
    color: props.household.color || '',
    icon: props.household.icon ?? 'home',
    image: null as File | null,
    tags: props.tags.map((tag) => tag.name),
    modules: Object.fromEntries(
        props.modules.map((m) => [m.module, m.enabled]),
    ) as Record<string, boolean>,
    default_split_type:
        props.default_split_type ??
        ('equal' as 'equal' | 'fixed' | 'percentage' | 'mixed'),
});

const imagePreview = ref<string | null>(props.household.image_url);
const imageRemoved = ref(false);

/**
 * Hand the form's precognition hook to the child fields, which only know the
 * field name as a string.
 */
function validateField(field?: string): void {
    if (field) {
        form.validate(field as never);

        return;
    }

    form.validate();
}

function submit() {
    form.transform((data) => {
        const payload: Record<string, any> = {
            name: data.name,
            description: data.description,
            color: data.color || null,
            icon: data.icon || null,
            modules: data.modules,
            tags: data.tags,
            default_split_type: data.default_split_type,
        };

        if (data.image) {
            payload.image = data.image;
        } else if (imageRemoved.value) {
            payload.remove_image = true;
        }

        return payload;
    });
    form.submit();
}

const inviteCodeCopied = ref(false);

function copyInviteCode(): void {
    if (props.household.invite_code) {
        navigator.clipboard.writeText(props.household.invite_code);
        inviteCodeCopied.value = true;
        setTimeout(() => {
            inviteCodeCopied.value = false;
        }, 2000);
    }
}

function regenerateInviteCode(): void {
    router.post(
        `/households/${props.household.id}/settings`,
        {
            name: props.household.name,
            regenerate_invite_code: true,
        },
        { preserveScroll: true },
    );
}

const resendingId = ref<string | null>(null);

function resendInvitation(invitation: HouseholdInvitation): void {
    if (resendingId.value) {
        return;
    }

    resendingId.value = invitation.id;
    router.post(
        `/households/${props.household.id}/invitations/${invitation.id}/resend`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                resendingId.value = null;
            },
        },
    );
}

function cancelInvitation(invitationId: string): void {
    router.delete(cancelInvitationRoute.url(invitationId), {
        preserveScroll: true,
    });
}

function relativeTime(iso: string): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const diffMs = date.getTime() - Date.now();
    const absDiff = Math.abs(diffMs);
    const formatter = new Intl.RelativeTimeFormat(locale.value, {
        numeric: 'auto',
    });
    const units: Array<[Intl.RelativeTimeFormatUnit, number]> = [
        ['year', 31536000000],
        ['month', 2592000000],
        ['day', 86400000],
        ['hour', 3600000],
        ['minute', 60000],
    ];

    for (const [unit, milliseconds] of units) {
        if (absDiff >= milliseconds) {
            return formatter.format(Math.round(diffMs / milliseconds), unit);
        }
    }

    return formatter.format(0, 'day');
}

function invitationCaption(invitation: HouseholdInvitation): string {
    if (invitation.status === 'accepted') {
        const date = invitation.accepted_at ?? invitation.created_at;

        return t('households.settings.acceptedOn', {
            date: date ? d(new Date(date), 'short') : '',
        });
    }

    return t('households.settings.sentAgo', {
        time: relativeTime(invitation.created_at),
    });
}

function invitationStatusLabel(status: string): string {
    return t(`households.settings.invitationStatuses.${status}`);
}

function splitTypeLabel(value: string): string {
    if (value === 'mixed') {
        return t('economy.ui.splitMixed');
    }

    if (value === 'percentage') {
        return t('economy.ui.splitPercentage');
    }

    if (value === 'fixed') {
        return t('economy.ui.splitFixed');
    }

    return t('economy.ui.splitEqual');
}

function accessProfileLabel(profile?: string): string {
    const key =
        profile && ['admin', 'member', 'buyer', 'reader'].includes(profile)
            ? profile
            : 'member';

    return t(`households.access.profiles.${key}`);
}

function linkModuleAccess(link: InviteLink): HouseholdModuleAccess {
    return link.module_access ?? page.props.householdAccessDefaults.member;
}

function levelChipClass(level: string): string {
    return level === 'none'
        ? 'bg-muted text-muted-foreground'
        : 'bg-secondary text-secondary-foreground';
}

const linkForm = useForm('post', storeInviteLink.url(props.household.id), {
    access_profile: 'member' as HouseholdAccessProfile,
    module_access: { ...page.props.householdAccessDefaults.member },
    expires_at: '',
    max_uses: '',
});

const copiedLinkId = ref<string | null>(null);

function createLink() {
    linkForm
        .transform((data) => ({
            access_profile: data.access_profile,
            module_access: data.module_access,
            expires_at: data.expires_at || null,
            max_uses: data.max_uses ? Number(data.max_uses) : null,
        }))
        .post(storeInviteLink.url(props.household.id), {
            preserveScroll: true,
            onSuccess: () => linkForm.reset(),
        });
}

function copyLink(link: InviteLink) {
    navigator.clipboard.writeText(link.url);
    copiedLinkId.value = link.id;
    setTimeout(() => {
        copiedLinkId.value = null;
    }, 2000);
}

function revokeLink(link: InviteLink) {
    router.delete(
        destroyInviteLink.url({ household: props.household.id, link: link.id }),
        {
            preserveScroll: true,
        },
    );
}

const showDeleteDialog = ref(false);
const deleting = ref(false);

function confirmDelete(): void {
    deleting.value = true;
    router.delete(destroy.url(props.household.id), {
        onFinish: () => {
            deleting.value = false;
            showDeleteDialog.value = false;
        },
    });
}

const showLeaveDialog = ref(false);
const leaving = ref(false);
const leaveError = ref<string | null>(null);

function openLeaveDialog(): void {
    leaveError.value = null;
    showLeaveDialog.value = true;
}

function confirmLeave(): void {
    leaving.value = true;
    leaveError.value = null;
    router.post(
        `/households/${props.household.id}/leave`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                showLeaveDialog.value = false;
            },
            onError: (errors) => {
                const first = Object.values(errors)[0];
                leaveError.value =
                    typeof first === 'string'
                        ? first
                        : t('households.settings.leaveFailed');
            },
            onFinish: () => {
                leaving.value = false;
            },
        },
    );
}

const leaveTitle = computed(() =>
    isSoleAdminWithOthers.value
        ? t('households.settings.leaveBlockedTitle')
        : t('households.settings.leaveTitle', { name: props.household.name }),
);
const leaveDescription = computed(() =>
    isSoleAdminWithOthers.value
        ? t('households.settings.leaveBlockedDescription', {
              name: props.household.name,
          })
        : t('households.settings.leaveDescription'),
);
</script>

<template>
    <Head :title="t('households.settings.title')" />

    <div class="flex flex-col">
        <header
            class="flex flex-col gap-4 border-b border-border bg-background px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8"
        >
            <div class="flex min-w-0 items-center gap-4">
                <Button variant="outline" size="icon" as-child>
                    <Link
                        href="/households"
                        :aria-label="t('households.settings.backLabel')"
                    >
                        <ArrowLeft aria-hidden="true" />
                    </Link>
                </Button>
                <div class="flex min-w-0 flex-col">
                    <nav
                        class="flex items-center gap-2 font-caption text-caption text-muted-foreground"
                    >
                        <Link href="/households" class="hover:text-foreground">
                            {{ t('nav.households') }}
                        </Link>
                        <span>/</span>
                        <span class="truncate text-foreground">
                            {{ household.name }}
                        </span>
                    </nav>
                    <h1 class="font-headline text-headline-lg text-foreground">
                        {{ t('households.settings.title') }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-3 sm:shrink-0">
                <template v-if="canManage">
                    <Button variant="outline" as-child>
                        <Link href="/households">
                            {{ t('common.actions.cancel') }}
                        </Link>
                    </Button>
                    <Button
                        type="submit"
                        form="household-settings-form"
                        :disabled="form.processing"
                    >
                        <Check aria-hidden="true" />
                        {{ t('households.settings.save') }}
                    </Button>
                </template>
                <Button v-else variant="outline" as-child>
                    <Link href="/households">
                        {{ t('households.settings.back') }}
                    </Link>
                </Button>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-content-max flex-col gap-6 px-4 py-6 sm:px-8"
        >
            <!-- Server-side warnings -->
            <Alert
                v-if="flashWarnings && flashWarnings.length > 0"
                class="border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
            >
                <AlertCircle class="h-4 w-4" />
                <AlertDescription>
                    <div class="font-medium">
                        {{ t('households.settings.moduleWarnings') }}
                    </div>
                    <ul class="mt-1 list-inside list-disc text-sm">
                        <li v-for="(warning, i) in flashWarnings" :key="i">
                            {{ t(warning.message) }}
                        </li>
                    </ul>
                </AlertDescription>
            </Alert>

            <!-- Member read-only banner -->
            <div
                v-if="!canManage"
                role="status"
                class="flex flex-col gap-3 rounded-lg border border-border bg-secondary/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-md border border-border bg-card text-muted-foreground"
                    >
                        <Lock class="size-4" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-label text-label-md text-foreground">
                            {{ t('households.settings.readOnlyTitle') }}
                        </p>
                        <p
                            class="font-caption text-caption text-muted-foreground"
                        >
                            {{ t('households.settings.readOnlyDescription') }}
                        </p>
                    </div>
                </div>
                <span
                    class="inline-flex shrink-0 items-center rounded-full border border-border bg-card px-2.5 py-1 font-caption text-caption text-muted-foreground"
                >
                    {{ t('households.settings.readOnlyRole') }}
                </span>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <form
                    id="household-settings-form"
                    class="flex flex-col gap-6 lg:col-span-5"
                    @submit.prevent="submit"
                >
                    <HouseholdSettingsForm
                        :form="form"
                        :image-preview="imagePreview"
                        :image-removed="imageRemoved"
                        :validate="validateField"
                        :validate-files="form.validateFiles"
                        :readonly="!canManage"
                        @update:image-preview="(val) => (imagePreview = val)"
                        @update:image-removed="(val) => (imageRemoved = val)"
                    />

                    <HouseholdModulesForm
                        :form="form"
                        :modules="modules"
                        :validate="validateField"
                        :readonly="!canManage"
                        :description="
                            canManage
                                ? t('households.modules.description')
                                : t(
                                      'households.settings.modulesReadOnlyDescription',
                                  )
                        "
                    />

                    <HouseholdTagsForm
                        :form="form"
                        :available-tags="available_tags"
                        :validate="validateField"
                        :readonly="!canManage"
                    />

                    <!-- Economy module defaults -->
                    <Card v-if="economyEnabled">
                        <CardHeader>
                            <CardTitle>{{
                                t('households.settings.economy')
                            }}</CardTitle>
                            <CardDescription>
                                {{
                                    t('households.settings.economyDescription')
                                }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-2">
                            <template v-if="canManage">
                                <Label for="default-split-type">
                                    {{ t('economy.ui.splitType') }}
                                </Label>
                                <Select
                                    v-model="form.default_split_type"
                                    @update:model-value="
                                        form.validate('default_split_type')
                                    "
                                >
                                    <SelectTrigger id="default-split-type">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectGroup>
                                            <SelectItem value="mixed">
                                                {{ t('economy.ui.splitMixed') }}
                                            </SelectItem>
                                            <SelectItem value="equal">
                                                {{ t('economy.ui.splitEqual') }}
                                            </SelectItem>
                                            <SelectItem value="percentage">
                                                {{
                                                    t(
                                                        'economy.ui.splitPercentage',
                                                    )
                                                }}
                                            </SelectItem>
                                            <SelectItem value="fixed">
                                                {{ t('economy.ui.splitFixed') }}
                                            </SelectItem>
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>
                                <p
                                    v-if="form.errors.default_split_type"
                                    class="text-sm text-destructive"
                                >
                                    {{ form.errors.default_split_type }}
                                </p>
                            </template>
                            <template v-else>
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{ t('economy.ui.splitType') }}
                                </span>
                                <div
                                    class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-secondary/50 px-3 font-body text-body-sm text-foreground"
                                >
                                    <span>{{
                                        splitTypeLabel(form.default_split_type)
                                    }}</span>
                                    <Lock
                                        class="size-4 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </div>
                            </template>
                        </CardContent>
                    </Card>

                    <!-- Household AI -->
                    <Card>
                        <CardContent class="flex flex-col gap-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex size-10 shrink-0 items-center justify-center rounded-md bg-secondary text-secondary-foreground"
                                    >
                                        <Sparkles
                                            class="size-5"
                                            aria-hidden="true"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <CardTitle>
                                            {{ t('ai.householdCard.title') }}
                                        </CardTitle>
                                        <CardDescription>
                                            {{
                                                t('ai.householdCard.subtitle', {
                                                    name: household.name,
                                                })
                                            }}
                                        </CardDescription>
                                    </div>
                                </div>
                                <Badge
                                    :variant="
                                        householdUsesOwnAi
                                            ? 'accent'
                                            : 'secondary'
                                    "
                                    class="shrink-0"
                                >
                                    {{
                                        householdUsesOwnAi
                                            ? t('ai.household.badgeCustom')
                                            : t('ai.household.badgeInherited')
                                    }}
                                </Badge>
                            </div>
                            <p
                                class="font-body text-body-sm text-pretty text-muted-foreground"
                            >
                                {{ t('ai.householdCard.description') }}
                            </p>
                            <div v-if="canManage">
                                <Button variant="outline" as-child>
                                    <Link
                                        :href="`/households/${household.id}/settings/ai`"
                                    >
                                        <SlidersHorizontal aria-hidden="true" />
                                        {{ t('ai.householdCard.configure') }}
                                    </Link>
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </form>

                <div class="flex flex-col gap-6 lg:col-span-7">
                    <!-- Members -->
                    <Card>
                        <CardHeader>
                            <div
                                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="flex flex-col gap-1">
                                    <CardTitle>
                                        {{
                                            t(
                                                'households.settings.membersTitle',
                                            )
                                        }}
                                    </CardTitle>
                                    <CardDescription>
                                        {{
                                            canManage
                                                ? t(
                                                      'households.settings.membersDescription',
                                                      { name: household.name },
                                                  )
                                                : t(
                                                      'households.settings.membersReadOnlyDescription',
                                                      { name: household.name },
                                                  )
                                        }}
                                    </CardDescription>
                                </div>
                                <Badge
                                    variant="secondary"
                                    class="shrink-0 tabular-nums"
                                >
                                    {{
                                        t('households.settings.peopleCount', {
                                            count: members.length,
                                        })
                                    }}
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <MemberList
                                :members="members"
                                :current-user-id="currentUserId"
                                :household-id="household.id"
                                :is-admin="canManage"
                                :owner-id="household.owner_id"
                                :has-open-settlement-expenses="
                                    has_open_settlement_expenses
                                "
                            />
                        </CardContent>
                    </Card>

                    <!-- Invitations and access -->
                    <Card id="invitations">
                        <CardHeader>
                            <div
                                class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="flex flex-col gap-1">
                                    <CardTitle>
                                        {{
                                            t(
                                                'households.settings.invitesTitle',
                                            )
                                        }}
                                    </CardTitle>
                                    <CardDescription>
                                        {{
                                            canManage
                                                ? t(
                                                      'households.settings.invitesDescription',
                                                  )
                                                : t(
                                                      'households.settings.invitesReadOnlyDescription',
                                                  )
                                        }}
                                    </CardDescription>
                                </div>
                                <div
                                    v-if="household.invite_code"
                                    class="flex shrink-0 items-center gap-3 rounded-md bg-secondary px-3 py-2"
                                >
                                    <div>
                                        <span
                                            class="block font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'households.settings.codeLabel',
                                                )
                                            }}
                                        </span>
                                        <span
                                            class="font-code text-code text-foreground"
                                        >
                                            {{ household.invite_code }}
                                        </span>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        :aria-label="t('households.show.copy')"
                                        @click="copyInviteCode"
                                    >
                                        <Copy aria-hidden="true" />
                                        {{
                                            inviteCodeCopied
                                                ? t('households.show.copied')
                                                : t('households.show.copy')
                                        }}
                                    </Button>
                                    <Button
                                        v-if="canManage"
                                        type="button"
                                        variant="outline"
                                        size="icon-sm"
                                        :aria-label="
                                            t(
                                                'households.settings.regenerateCode',
                                            )
                                        "
                                        :title="
                                            t(
                                                'households.settings.regenerateCode',
                                            )
                                        "
                                        @click="regenerateInviteCode"
                                    >
                                        <RefreshCw aria-hidden="true" />
                                    </Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-5">
                            <HouseholdInviteForm
                                v-if="canManage"
                                :household-id="household.id"
                            />

                            <div class="flex flex-col gap-2">
                                <span
                                    class="font-label text-label-md text-foreground"
                                >
                                    {{
                                        t(
                                            'households.settings.invitationStatus',
                                        )
                                    }}
                                </span>
                                <ul
                                    v-if="invitations.length > 0"
                                    class="flex flex-col divide-y divide-border"
                                >
                                    <li
                                        v-for="invitation in invitations"
                                        :key="invitation.id"
                                        class="flex flex-col gap-3 py-3.5 first:pt-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
                                    >
                                        <div class="min-w-0">
                                            <p
                                                class="truncate font-body text-body-sm text-foreground"
                                            >
                                                {{ invitation.email }}
                                            </p>
                                            <p
                                                class="font-caption text-caption text-muted-foreground"
                                            >
                                                {{
                                                    invitationCaption(
                                                        invitation,
                                                    )
                                                }}
                                            </p>
                                        </div>
                                        <div
                                            class="flex shrink-0 flex-wrap items-center gap-2 sm:gap-3"
                                        >
                                            <span
                                                v-if="
                                                    invitation.status ===
                                                    'pending'
                                                "
                                                class="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-1 font-caption text-caption text-warning-foreground dark:text-accent-foreground"
                                            >
                                                <Clock
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                <span>
                                                    {{
                                                        invitationStatusLabel(
                                                            invitation.status,
                                                        )
                                                    }}
                                                </span>
                                            </span>
                                            <span
                                                v-else-if="
                                                    invitation.status ===
                                                    'expired'
                                                "
                                                class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 font-caption text-caption text-muted-foreground"
                                            >
                                                <AlertCircle
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                <span>
                                                    {{
                                                        invitationStatusLabel(
                                                            invitation.status,
                                                        )
                                                    }}
                                                </span>
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 rounded-full bg-accent px-2.5 py-1 font-caption text-caption text-accent-foreground"
                                            >
                                                <CheckCircle2
                                                    class="size-3"
                                                    aria-hidden="true"
                                                />
                                                <span>
                                                    {{
                                                        invitationStatusLabel(
                                                            invitation.status,
                                                        )
                                                    }}
                                                </span>
                                            </span>

                                            <template
                                                v-if="
                                                    canManage &&
                                                    invitation.status ===
                                                        'pending'
                                                "
                                            >
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    :disabled="
                                                        resendingId ===
                                                        invitation.id
                                                    "
                                                    :aria-label="
                                                        t(
                                                            'households.settings.resendLabel',
                                                            {
                                                                email: invitation.email,
                                                            },
                                                        )
                                                    "
                                                    @click="
                                                        resendInvitation(
                                                            invitation,
                                                        )
                                                    "
                                                >
                                                    <Mail aria-hidden="true" />
                                                    {{
                                                        t(
                                                            'households.settings.resendInvitation',
                                                        )
                                                    }}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    class="text-destructive hover:text-destructive"
                                                    :aria-label="
                                                        t(
                                                            'households.settings.cancelInvitationLabel',
                                                            {
                                                                email: invitation.email,
                                                            },
                                                        )
                                                    "
                                                    @click="
                                                        cancelInvitation(
                                                            invitation.id,
                                                        )
                                                    "
                                                >
                                                    <X aria-hidden="true" />
                                                    {{
                                                        t(
                                                            'households.settings.revokeInvitation',
                                                        )
                                                    }}
                                                </Button>
                                            </template>
                                            <template
                                                v-else-if="
                                                    canManage &&
                                                    invitation.status ===
                                                        'expired'
                                                "
                                            >
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    :disabled="
                                                        resendingId ===
                                                        invitation.id
                                                    "
                                                    :aria-label="
                                                        t(
                                                            'households.settings.resendLabel',
                                                            {
                                                                email: invitation.email,
                                                            },
                                                        )
                                                    "
                                                    @click="
                                                        resendInvitation(
                                                            invitation,
                                                        )
                                                    "
                                                >
                                                    <RefreshCw
                                                        aria-hidden="true"
                                                    />
                                                    {{
                                                        t(
                                                            'households.settings.resendInvitation',
                                                        )
                                                    }}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    class="text-muted-foreground"
                                                    :aria-label="
                                                        t(
                                                            'households.settings.deleteInvitationLabel',
                                                            {
                                                                email: invitation.email,
                                                            },
                                                        )
                                                    "
                                                    @click="
                                                        cancelInvitation(
                                                            invitation.id,
                                                        )
                                                    "
                                                >
                                                    <Trash2
                                                        aria-hidden="true"
                                                    />
                                                    {{
                                                        t(
                                                            'households.settings.deleteInvitation',
                                                        )
                                                    }}
                                                </Button>
                                            </template>
                                        </div>
                                    </li>
                                </ul>
                                <p
                                    v-else
                                    class="font-body text-body-sm text-muted-foreground"
                                >
                                    {{
                                        t(
                                            'households.settings.invitationsEmpty',
                                        )
                                    }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Reusable invitation links -->
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {{ t('households.settings.inviteLinks') }}
                            </CardTitle>
                            <CardDescription>
                                {{
                                    canManage
                                        ? t(
                                              'households.settings.inviteLinksDescription',
                                          )
                                        : t(
                                              'households.settings.inviteLinksReadOnlyDescription',
                                          )
                                }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-5">
                            <form
                                v-if="canManage"
                                class="flex flex-col gap-4 rounded-md border border-border bg-background p-4"
                                @submit.prevent="createLink"
                            >
                                <HouseholdAccessForm
                                    v-model:access-profile="
                                        linkForm.access_profile
                                    "
                                    v-model:module-access="
                                        linkForm.module_access
                                    "
                                />
                                <div
                                    class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                                >
                                    <div class="grid gap-1.5">
                                        <Label for="link-expires-at">
                                            {{
                                                t(
                                                    'households.settings.inviteLinksExpiry',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="link-expires-at"
                                            v-model="linkForm.expires_at"
                                            type="date"
                                            @change="
                                                linkForm.validate('expires_at')
                                            "
                                        />
                                    </div>
                                    <div class="grid gap-1.5">
                                        <Label for="link-max-uses">
                                            {{
                                                t(
                                                    'households.settings.inviteLinksMaxUses',
                                                )
                                            }}
                                        </Label>
                                        <Input
                                            id="link-max-uses"
                                            v-model="linkForm.max_uses"
                                            type="number"
                                            min="1"
                                            placeholder="∞"
                                            @blur="
                                                linkForm.validate('max_uses')
                                            "
                                            @input="
                                                linkForm.validate('max_uses')
                                            "
                                        />
                                    </div>
                                </div>
                                <p
                                    v-if="
                                        linkForm.errors.expires_at ||
                                        linkForm.errors.max_uses
                                    "
                                    class="text-sm text-destructive"
                                >
                                    {{
                                        linkForm.errors.expires_at ||
                                        linkForm.errors.max_uses
                                    }}
                                </p>
                                <div
                                    class="flex flex-col gap-3 border-t border-border pt-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <p
                                        class="font-caption text-caption text-muted-foreground"
                                    >
                                        {{
                                            t(
                                                'households.settings.inviteLinksHint',
                                            )
                                        }}
                                    </p>
                                    <Button
                                        type="submit"
                                        variant="secondary"
                                        class="shrink-0"
                                        :disabled="linkForm.processing"
                                    >
                                        <LinkIcon aria-hidden="true" />
                                        {{
                                            t(
                                                'households.settings.inviteLinksCreate',
                                            )
                                        }}
                                    </Button>
                                </div>
                            </form>

                            <ul
                                v-if="invite_links?.length"
                                class="flex flex-col divide-y divide-border"
                            >
                                <li
                                    v-for="link in invite_links"
                                    :key="link.id"
                                    class="flex flex-col gap-2 py-3 first:pt-0 sm:flex-row sm:items-start sm:justify-between sm:gap-3"
                                >
                                    <div class="flex min-w-0 flex-col gap-1.5">
                                        <p
                                            class="truncate font-code text-code"
                                            :class="
                                                link.revoked_at
                                                    ? 'text-muted-foreground'
                                                    : 'text-foreground'
                                            "
                                        >
                                            {{ link.url }}
                                        </p>
                                        <p
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{
                                                t(
                                                    'households.settings.inviteLinksUses',
                                                    {
                                                        used: link.uses_count,
                                                        max:
                                                            link.max_uses ??
                                                            '∞',
                                                    },
                                                )
                                            }}
                                            ·
                                            {{
                                                link.revoked_at
                                                    ? t(
                                                          'households.settings.inviteLinksRevoked',
                                                      )
                                                    : !link.usable
                                                      ? t(
                                                            'households.settings.inviteLinksExpired',
                                                        )
                                                      : link.expires_at
                                                        ? t(
                                                              'households.settings.inviteLinksExpires',
                                                              {
                                                                  date: new Date(
                                                                      link.expires_at,
                                                                  ).toLocaleDateString(),
                                                              },
                                                          )
                                                        : t(
                                                              'households.settings.inviteLinksNeverExpires',
                                                          )
                                            }}
                                        </p>
                                        <div
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <span
                                                class="inline-flex items-center rounded px-2 py-0.5 font-caption text-caption"
                                                :class="
                                                    link.revoked_at
                                                        ? 'bg-muted text-muted-foreground'
                                                        : 'bg-accent text-accent-foreground'
                                                "
                                            >
                                                {{
                                                    t(
                                                        'households.settings.linkProfileChip',
                                                        {
                                                            profile:
                                                                accessProfileLabel(
                                                                    link.access_profile,
                                                                ),
                                                        },
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-for="area in HOUSEHOLD_AREAS"
                                                :key="area"
                                                class="inline-flex items-center rounded px-2 py-0.5 font-caption text-caption"
                                                :class="
                                                    levelChipClass(
                                                        linkModuleAccess(link)[
                                                            area
                                                        ],
                                                    )
                                                "
                                            >
                                                {{
                                                    t(
                                                        'households.members.permissionChip',
                                                        {
                                                            area: t(
                                                                `households.access.areas.${area}`,
                                                            ),
                                                            level: t(
                                                                `households.access.levels.${linkModuleAccess(link)[area]}`,
                                                            ),
                                                        },
                                                    )
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                    <div
                                        class="flex shrink-0 items-center gap-2"
                                    >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            @click="copyLink(link)"
                                        >
                                            <Check
                                                v-if="copiedLinkId === link.id"
                                                aria-hidden="true"
                                            />
                                            <Copy v-else aria-hidden="true" />
                                            {{
                                                t(
                                                    'households.settings.inviteLinksCopy',
                                                )
                                            }}
                                        </Button>
                                        <Button
                                            v-if="canManage && !link.revoked_at"
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="text-destructive hover:text-destructive"
                                            @click="revokeLink(link)"
                                        >
                                            {{
                                                t(
                                                    'households.settings.inviteLinksRevoke',
                                                )
                                            }}
                                        </Button>
                                    </div>
                                </li>
                            </ul>
                            <p
                                v-else
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{ t('households.settings.inviteLinksEmpty') }}
                            </p>
                        </CardContent>
                    </Card>

                    <!-- Danger zone -->
                    <section
                        class="flex flex-col gap-4 rounded-lg border border-destructive bg-card p-6 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
                    >
                        <div class="flex min-w-0 flex-col gap-1">
                            <h2
                                class="truncate font-title text-title-md text-destructive"
                            >
                                {{ t('households.settings.dangerZone') }}
                            </h2>
                            <p
                                class="font-body text-body-sm text-muted-foreground"
                            >
                                {{
                                    canManage
                                        ? t(
                                              'households.settings.dangerZoneDescription',
                                          )
                                        : t(
                                              'households.settings.dangerZoneMemberDescription',
                                          )
                                }}
                            </p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                :class="
                                    canManage
                                        ? ''
                                        : 'border-destructive text-destructive hover:text-destructive'
                                "
                                @click="openLeaveDialog"
                            >
                                <LogOut aria-hidden="true" />
                                {{
                                    canManage
                                        ? t('households.settings.leave')
                                        : t(
                                              'households.settings.leaveHousehold',
                                          )
                                }}
                            </Button>
                            <Button
                                v-if="canManage && isOwner"
                                type="button"
                                variant="destructive"
                                @click="showDeleteDialog = true"
                            >
                                <Trash2 aria-hidden="true" />
                                {{ t('households.settings.deleteHousehold') }}
                            </Button>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <ConfirmDialog
        :open="showDeleteDialog"
        :title="
            t('households.settings.deleteTitle', {
                name: household.name,
            })
        "
        :description="
            t('households.settings.deleteDescription', {
                count: members.length,
            })
        "
        :confirm-label="t('households.settings.deleteConfirm')"
        :processing="deleting"
        @update:open="showDeleteDialog = $event"
        @confirm="confirmDelete"
    />

    <AlertDialog
        :open="showLeaveDialog"
        @update:open="showLeaveDialog = $event"
    >
        <AlertDialogContent class="gap-4 p-6">
            <AlertDialogHeader class="gap-1">
                <AlertDialogTitle>{{ leaveTitle }}</AlertDialogTitle>
                <AlertDialogDescription>
                    {{ leaveDescription }}
                </AlertDialogDescription>
                <div
                    v-if="
                        has_open_settlement_expenses && !isSoleAdminWithOthers
                    "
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
                            t('households.settings.openSettlementWarning', {
                                name: currentMemberName,
                            })
                        }}
                    </p>
                </div>
                <p
                    v-if="leaveError"
                    class="font-body text-body-sm text-destructive"
                    role="alert"
                >
                    {{ leaveError }}
                </p>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel
                    variant="outline"
                    class="h-10 px-4"
                    :disabled="leaving"
                >
                    {{ t('common.actions.cancel') }}
                </AlertDialogCancel>
                <AlertDialogAction
                    v-if="!isSoleAdminWithOthers"
                    class="h-10 bg-destructive px-4 text-destructive-foreground hover:bg-destructive hover:opacity-90"
                    :disabled="leaving"
                    @click="confirmLeave"
                >
                    {{ t('households.settings.leaveConfirm') }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
