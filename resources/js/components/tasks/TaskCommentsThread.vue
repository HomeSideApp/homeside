<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { MessageCircle, Reply, Send } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatTaskDateTime, memberInitials } from '@/lib/tasks';
import { store as taskCommentStore } from '@/routes/households/tasks/comments';
import { store as incidentCommentStore } from '@/routes/households/tasks/incidents/comments';
import type { TaskComment } from '@/types/tasks';

const props = withDefaults(
    defineProps<{
        householdId: string;
        targetType: 'task' | 'incident';
        targetId: string;
        comments: TaskComment[];
        canWrite: boolean;
        threadKind?: 'task' | 'maintenance' | 'routine' | 'incident';
    }>(),
    {
        threadKind: 'task',
    },
);

const { t, locale } = useI18n();
const body = ref('');
const replyToId = ref<string | null>(null);
const replyBody = ref('');
const processing = ref(false);
const replyProcessing = ref(false);
const error = ref<string | null>(null);
const replyError = ref<string | null>(null);

const emojis = ['👍', '✅', '👏', '❤️', '😂', '🙌', '🔥', '👀', '⚠️', '🛠️'];

watch(
    () => props.comments,
    () => {
        error.value = null;
        replyError.value = null;
    },
);

const threadLabel = computed(() => {
    if (props.threadKind === 'incident') {
        return t('tasks.comments.threadIncident');
    }

    if (props.threadKind === 'maintenance') {
        return t('tasks.comments.threadMaintenance');
    }

    return t('tasks.comments.threadTask');
});

function countComments(comments: TaskComment[]): number {
    return comments.reduce(
        (total, comment) => total + 1 + countComments(comment.replies ?? []),
        0,
    );
}

const totalCount = computed(() => countComments(props.comments));

function storeUrl(): string {
    if (props.targetType === 'incident') {
        return incidentCommentStore.url({
            household: props.householdId,
            incident: props.targetId,
        });
    }

    return taskCommentStore.url({
        household: props.householdId,
        task: props.targetId,
    });
}

function submit(parentId: string | null = null): void {
    const value = (parentId ? replyBody.value : body.value).trim();

    if (value === '') {
        if (parentId) {
            replyError.value = t('tasks.comments.errorRequired');
        } else {
            error.value = t('tasks.comments.errorRequired');
        }

        return;
    }

    if (parentId) {
        replyProcessing.value = true;
        replyError.value = null;
    } else {
        processing.value = true;
        error.value = null;
    }

    router.post(
        storeUrl(),
        { body: value, parent_id: parentId },
        {
            preserveScroll: true,
            onSuccess: () => {
                if (parentId) {
                    replyBody.value = '';
                    replyToId.value = null;
                } else {
                    body.value = '';
                }
            },
            onError: (errors: Record<string, string>) => {
                const message =
                    errors.body ??
                    errors.form ??
                    t('tasks.comments.errorGeneric');

                if (parentId) {
                    replyError.value = message;
                } else {
                    error.value = message;
                }
            },
            onFinish: () => {
                processing.value = false;
                replyProcessing.value = false;
            },
        },
    );
}

function openReply(commentId: string): void {
    replyToId.value = replyToId.value === commentId ? null : commentId;
    replyBody.value = '';
    replyError.value = null;
}

function appendEmoji(target: 'main' | 'reply', emoji: string): void {
    if (target === 'main') {
        body.value = `${body.value}${emoji}`;

        return;
    }

    replyBody.value = `${replyBody.value}${emoji}`;
}

function authorName(comment: TaskComment): string {
    return comment.author_name ?? t('tasks.comments.memberFallback');
}

function createdAt(comment: TaskComment): string {
    return formatTaskDateTime(comment.created_at, locale.value);
}
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-lg border border-border bg-card p-4 sm:p-5"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <MessageCircle
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                <h2 class="font-title text-title-md text-foreground">
                    {{ t('tasks.comments.title') }}
                </h2>
                <span
                    class="rounded-full bg-secondary px-2 py-0.5 font-caption text-caption text-secondary-foreground tabular-nums"
                >
                    {{ totalCount }}
                </span>
            </div>
            <span class="font-caption text-caption text-muted-foreground">
                {{ threadLabel }}
            </span>
        </div>

        <div
            v-if="comments.length === 0"
            class="rounded-md border border-dashed border-border px-3 py-4 text-center font-body text-body-sm text-muted-foreground"
        >
            {{ t('tasks.comments.empty') }}
        </div>

        <div v-else class="flex flex-col gap-4">
            <article
                v-for="comment in comments"
                :key="comment.id"
                class="flex flex-col gap-3"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-secondary font-caption text-caption text-secondary-foreground"
                        aria-hidden="true"
                    >
                        {{ memberInitials(authorName(comment)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="font-label text-label-md text-foreground"
                            >
                                {{ authorName(comment) }}
                            </span>
                            <span
                                v-if="createdAt(comment)"
                                class="font-caption text-caption text-muted-foreground"
                            >
                                {{ createdAt(comment) }}
                            </span>
                        </div>
                        <p
                            class="font-body text-body-sm whitespace-pre-line text-foreground"
                        >
                            {{ comment.body }}
                        </p>
                        <div
                            v-if="canWrite"
                            class="mt-1.5 flex items-center gap-2"
                        >
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                @click="openReply(comment.id)"
                            >
                                <Reply aria-hidden="true" />
                                {{
                                    replyToId === comment.id
                                        ? t('tasks.comments.cancelReply')
                                        : t('tasks.comments.reply')
                                }}
                            </Button>
                        </div>

                        <div
                            v-if="replyToId === comment.id"
                            class="mt-2 flex flex-col gap-2 rounded-md border border-border bg-background p-3"
                        >
                            <Textarea
                                v-model="replyBody"
                                rows="2"
                                maxlength="5000"
                                :placeholder="
                                    t('tasks.comments.replyPlaceholder', {
                                        name: authorName(comment),
                                    })
                                "
                            />
                            <p
                                v-if="replyError"
                                class="font-body text-body-sm text-destructive"
                                role="alert"
                            >
                                {{ replyError }}
                            </p>
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex flex-wrap gap-1">
                                    <button
                                        v-for="emoji in emojis"
                                        :key="`reply-${emoji}`"
                                        type="button"
                                        class="rounded px-1.5 py-0.5 text-sm hover:bg-secondary"
                                        @click="appendEmoji('reply', emoji)"
                                    >
                                        {{ emoji }}
                                    </button>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    :disabled="replyProcessing"
                                    @click="submit(comment.id)"
                                >
                                    {{ t('tasks.comments.reply') }}
                                </Button>
                            </div>
                        </div>

                        <div
                            v-if="(comment.replies ?? []).length > 0"
                            class="mt-3 flex flex-col gap-3 border-l-2 border-border pl-4"
                        >
                            <article
                                v-for="reply in comment.replies ?? []"
                                :key="reply.id"
                                class="flex items-start gap-3"
                            >
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-full bg-secondary font-caption text-caption text-secondary-foreground"
                                    aria-hidden="true"
                                >
                                    {{ memberInitials(authorName(reply)) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="font-label text-label-md text-foreground"
                                        >
                                            {{ authorName(reply) }}
                                        </span>
                                        <span
                                            v-if="createdAt(reply)"
                                            class="font-caption text-caption text-muted-foreground"
                                        >
                                            {{ createdAt(reply) }}
                                        </span>
                                    </div>
                                    <p
                                        class="font-body text-body-sm whitespace-pre-line text-foreground"
                                    >
                                        {{ reply.body }}
                                    </p>
                                    <Button
                                        v-if="canWrite"
                                        type="button"
                                        variant="ghost"
                                        size="xs"
                                        class="mt-1"
                                        @click="openReply(reply.id)"
                                    >
                                        {{ t('tasks.comments.reply') }}
                                    </Button>
                                    <div
                                        v-if="replyToId === reply.id"
                                        class="mt-2 flex flex-col gap-2 rounded-md border border-border bg-background p-3"
                                    >
                                        <Textarea
                                            v-model="replyBody"
                                            rows="2"
                                            maxlength="5000"
                                            :placeholder="
                                                t(
                                                    'tasks.comments.replyPlaceholder',
                                                    {
                                                        name: authorName(reply),
                                                    },
                                                )
                                            "
                                        />
                                        <p
                                            v-if="replyError"
                                            class="font-body text-body-sm text-destructive"
                                            role="alert"
                                        >
                                            {{ replyError }}
                                        </p>
                                        <div class="flex justify-end">
                                            <Button
                                                type="button"
                                                size="sm"
                                                :disabled="replyProcessing"
                                                @click="submit(reply.id)"
                                            >
                                                {{ t('tasks.comments.reply') }}
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <form
            v-if="canWrite"
            class="flex flex-col gap-2 border-t border-border pt-4"
            @submit.prevent="submit(null)"
        >
            <Textarea
                v-model="body"
                rows="3"
                maxlength="5000"
                :placeholder="t('tasks.comments.placeholder')"
            />
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="emoji in emojis"
                        :key="`main-${emoji}`"
                        type="button"
                        class="rounded px-1.5 py-0.5 text-sm hover:bg-secondary"
                        :aria-label="t('tasks.comments.emojiLabel')"
                        @click="appendEmoji('main', emoji)"
                    >
                        {{ emoji }}
                    </button>
                </div>
                <Button type="submit" :disabled="processing">
                    <Send aria-hidden="true" />
                    {{
                        processing
                            ? t('tasks.comments.submitting')
                            : t('tasks.comments.submit')
                    }}
                </Button>
            </div>
            <p
                v-if="error"
                class="font-body text-body-sm text-destructive"
                role="alert"
            >
                {{ error }}
            </p>
        </form>
    </section>
</template>
