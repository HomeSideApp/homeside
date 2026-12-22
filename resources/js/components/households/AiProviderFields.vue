<script setup lang="ts">
import {
    Brain,
    Braces,
    Check,
    Cloud,
    Eye,
    FileJson,
    HelpCircle,
    Info,
    Laptop,
    Lock,
    Paperclip,
    Search,
    Server,
    ShieldCheck,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import PasswordInput from '@/components/PasswordInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import type { AiProviderFormFields } from '@/types';

const provider = defineModel<AiProviderFormFields>({ required: true });

const props = withDefaults(
    defineProps<{
        editing?: boolean;
        canBrowse?: boolean;
        errors?: Record<string, string | undefined>;
    }>(),
    {
        editing: false,
        canBrowse: false,
        errors: () => ({}),
    },
);

const emit = defineEmits<{
    browse: [];
}>();

const { t } = useI18n();

const capabilityErrors = computed(() =>
    Object.entries(props.errors ?? {})
        .filter(
            ([key]) =>
                key === 'configuration' ||
                key.startsWith('configuration.model_capabilities'),
        )
        .map(([, message]) => message)
        .filter((message): message is string => Boolean(message)),
);
const moduleErrors = computed(() =>
    Object.entries(props.errors ?? {})
        .filter(
            ([key]) =>
                key === 'module' ||
                key === 'modules' ||
                key.startsWith('modules.'),
        )
        .map(([, message]) => message)
        .filter((message): message is string => Boolean(message)),
);

const availableModules = [
    'general',
    'economy',
    'recipes',
    'assistant',
    'image_generation',
    'translations',
];

const privacyOptions = [
    { value: 'local', key: 'local', icon: Laptop },
    { value: 'self_hosted', key: 'selfHosted', icon: Server },
    { value: 'cloud', key: 'cloud', icon: Cloud },
    { value: 'unknown', key: 'unknown', icon: HelpCircle },
];

const fallbackOptions = [
    { value: 'local_only', key: 'localOnly', icon: Laptop },
    {
        value: 'same_privacy_level',
        key: 'samePrivacy',
        icon: ShieldCheck,
    },
    { value: 'allow_cloud', key: 'allowCloud', icon: Cloud },
];

function setReasoning(enabled: boolean) {
    provider.value.configuration.model_capabilities.reasoning = enabled;
    provider.value.reasoning = enabled;
}

function setContext(value: string | number) {
    const context = value === '' ? null : Number(value);
    provider.value.context_window = context;
    provider.value.configuration.model_capabilities.context_tokens = context;
}

function setTemperature(value: string | number) {
    provider.value.configuration.temperature =
        value === '' ? null : Number(value);
}

function setOutputLimit(value: string | number) {
    provider.value.max_output_tokens = value === '' ? null : Number(value);
}

function toggleModule(module: string) {
    const index = provider.value.modules.indexOf(module);

    if (index >= 0) {
        provider.value.modules.splice(index, 1);

        return;
    }

    provider.value.modules.push(module);
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <section class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Field
                :label="t('households.aiProviders.name')"
                :error="props.errors?.name"
            >
                <Input
                    v-model="provider.name"
                    :placeholder="t('households.aiProviders.namePlaceholder')"
                />
            </Field>
            <Field
                :label="t('households.aiProviders.driver')"
                :error="props.errors?.driver ?? props.errors?.type"
            >
                <Select v-model="provider.driver">
                    <SelectTrigger><SelectValue /></SelectTrigger>
                    <SelectContent>
                        <SelectItem value="openai">OpenAI</SelectItem>
                        <SelectItem value="anthropic">Anthropic</SelectItem>
                        <SelectItem value="gemini">Google Gemini</SelectItem>
                        <SelectItem value="ollama">
                            Ollama ({{
                                t(
                                    'households.aiProviders.local',
                                ).toLocaleLowerCase()
                            }})
                        </SelectItem>
                        <SelectItem value="openai-compatible"
                            >OpenAI Compatible</SelectItem
                        >
                        <SelectItem value="openrouter">OpenRouter</SelectItem>
                        <SelectItem value="xai">xAI (Grok)</SelectItem>
                        <SelectItem value="groq">Groq</SelectItem>
                        <SelectItem value="deepseek">DeepSeek</SelectItem>
                        <SelectItem value="mistral">Mistral</SelectItem>
                    </SelectContent>
                </Select>
            </Field>
            <Field :error="props.errors?.model">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-label text-label-md text-foreground">
                        {{ t('households.aiProviders.model') }}
                    </span>
                    <div class="flex items-center gap-1">
                        <Popover>
                            <PopoverTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="size-6"
                                    type="button"
                                    :disabled="
                                        !provider.family &&
                                        !provider.description
                                    "
                                    :aria-label="
                                        t('households.aiProviders.modelDetails')
                                    "
                                >
                                    <Info class="size-4" />
                                </Button>
                            </PopoverTrigger>
                            <PopoverContent
                                align="start"
                                class="w-80 max-w-[calc(100vw-2rem)] space-y-2 text-sm"
                            >
                                <p v-if="provider.family" class="font-medium">
                                    {{ provider.family }}
                                </p>
                                <p
                                    v-if="provider.description"
                                    class="text-muted-foreground"
                                >
                                    {{ provider.description }}
                                </p>
                                <div class="flex flex-wrap gap-1.5">
                                    <Badge
                                        v-if="provider.attachment"
                                        variant="secondary"
                                        ><Paperclip class="mr-1 size-3" />{{
                                            t('catalog.vision')
                                        }}</Badge
                                    >
                                    <Badge
                                        v-if="provider.reasoning"
                                        variant="secondary"
                                        ><Brain class="mr-1 size-3" />{{
                                            t('catalog.reasoning')
                                        }}</Badge
                                    >
                                    <Badge
                                        v-if="provider.tool_call"
                                        variant="secondary"
                                        ><Wrench class="mr-1 size-3" />{{
                                            t('catalog.tools')
                                        }}</Badge
                                    >
                                    <Badge
                                        v-if="provider.structured_output"
                                        variant="secondary"
                                        ><FileJson class="mr-1 size-3" />{{
                                            t('catalog.json')
                                        }}</Badge
                                    >
                                    <Badge
                                        v-if="provider.open_weights"
                                        variant="secondary"
                                        ><Lock class="mr-1 size-3" />{{
                                            t('catalog.openWeights')
                                        }}</Badge
                                    >
                                </div>
                            </PopoverContent>
                        </Popover>
                        <Button
                            v-if="canBrowse"
                            variant="link"
                            size="sm"
                            type="button"
                            class="h-auto px-1 font-caption text-caption text-primary"
                            @click="emit('browse')"
                        >
                            <Search class="size-3" aria-hidden="true" />
                            {{ t('catalog.browseModels') }}
                        </Button>
                    </div>
                </div>
                <Input
                    v-model="provider.model"
                    class="font-code text-code"
                    placeholder="gpt-4o"
                />
            </Field>
            <Field
                :label="t('households.aiProviders.baseUrl')"
                :error="props.errors?.base_url"
            >
                <Input
                    v-model="provider.base_url"
                    class="font-code text-code"
                    placeholder="https://api.example.com/v1"
                />
            </Field>
            <Field
                class="md:col-span-2"
                :label="
                    editing
                        ? t('households.aiProviders.apiKey')
                        : t('households.aiProviders.apiKeyShort')
                "
                :error="props.errors?.api_key"
            >
                <PasswordInput
                    :model-value="provider.api_key"
                    class="font-code text-code"
                    placeholder="sk-..."
                    @update:model-value="
                        (value: string | number) =>
                            (provider.api_key = String(value))
                    "
                />
            </Field>
        </section>

        <section
            class="flex flex-col gap-4 rounded-md border border-border bg-background p-4"
        >
            <span class="font-label text-label-md text-foreground">
                {{ t('households.aiProviders.modelConfigurationSection') }}
            </span>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <Field
                    :label="t('catalog.temperature')"
                    :error="props.errors?.['configuration.temperature']"
                >
                    <Input
                        :model-value="provider.configuration.temperature ?? ''"
                        type="number"
                        min="0"
                        max="2"
                        step="0.1"
                        placeholder="0.7"
                        class="font-code text-code"
                        @update:model-value="setTemperature"
                    />
                </Field>
                <Field
                    :label="t('catalog.context')"
                    :error="
                        props.errors?.context_window ??
                        props.errors?.[
                            'configuration.model_capabilities.context_tokens'
                        ]
                    "
                >
                    <Input
                        :model-value="provider.context_window ?? ''"
                        type="number"
                        min="1024"
                        :placeholder="t('catalog.contextWindowHint')"
                        class="font-code text-code"
                        @update:model-value="setContext"
                    />
                </Field>
                <Field
                    :label="t('catalog.outputLimit')"
                    :error="props.errors?.max_output_tokens"
                >
                    <Input
                        :model-value="provider.max_output_tokens ?? ''"
                        type="number"
                        min="1"
                        :placeholder="t('catalog.outputLimitHint')"
                        class="font-code text-code"
                        @update:model-value="setOutputLimit"
                    />
                </Field>
            </div>

            <div class="flex flex-col gap-2 border-t border-border pt-3">
                <span class="font-caption text-caption text-muted-foreground">
                    {{ t('households.aiProviders.capabilities') }}
                </span>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border bg-card px-3 py-2.5"
                    >
                        <span
                            class="flex min-w-0 items-center gap-2 font-label text-caption text-foreground"
                        >
                            <Brain
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                t('households.aiProviders.reasoningMode')
                            }}</span>
                        </span>
                        <Switch
                            :checked="
                                provider.configuration.model_capabilities
                                    .reasoning
                            "
                            :aria-label="
                                t('households.aiProviders.reasoningMode')
                            "
                            @update:checked="setReasoning"
                        />
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border bg-card px-3 py-2.5"
                    >
                        <span
                            class="flex min-w-0 items-center gap-2 font-label text-caption text-foreground"
                        >
                            <Eye
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                t('catalog.vision')
                            }}</span>
                        </span>
                        <Switch
                            :checked="provider.attachment"
                            :aria-label="t('catalog.vision')"
                            @update:checked="
                                (enabled: boolean) =>
                                    (provider.attachment = enabled)
                            "
                        />
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border bg-card px-3 py-2.5"
                    >
                        <span
                            class="flex min-w-0 items-center gap-2 font-label text-caption text-foreground"
                        >
                            <Wrench
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                t('catalog.tools')
                            }}</span>
                        </span>
                        <Switch
                            :checked="provider.tool_call"
                            :aria-label="t('catalog.tools')"
                            @update:checked="
                                (enabled: boolean) =>
                                    (provider.tool_call = enabled)
                            "
                        />
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 rounded-md border border-border bg-card px-3 py-2.5"
                    >
                        <span
                            class="flex min-w-0 items-center gap-2 font-label text-caption text-foreground"
                        >
                            <Braces
                                class="size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{
                                t('catalog.json')
                            }}</span>
                        </span>
                        <Switch
                            :checked="provider.structured_output"
                            :aria-label="t('catalog.json')"
                            @update:checked="
                                (enabled: boolean) =>
                                    (provider.structured_output = enabled)
                            "
                        />
                    </div>
                </div>
                <div
                    v-if="capabilityErrors.length > 0"
                    class="space-y-1 font-caption text-caption text-destructive"
                    role="alert"
                >
                    <p v-for="message in capabilityErrors" :key="message">
                        {{ message }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Field :label="t('households.aiProviders.reasoningEffort')">
                    <Select
                        v-model="
                            provider.configuration.model_capabilities
                                .reasoning_effort
                        "
                        :disabled="
                            !provider.configuration.model_capabilities.reasoning
                        "
                    >
                        <SelectTrigger>
                            <SelectValue
                                :placeholder="
                                    t(
                                        'households.aiProviders.selectReasoningEffort',
                                    )
                                "
                            />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="low">{{
                                t('households.aiProviders.reasoningEffortLow')
                            }}</SelectItem>
                            <SelectItem value="medium">{{
                                t(
                                    'households.aiProviders.reasoningEffortMedium',
                                )
                            }}</SelectItem>
                            <SelectItem value="high">{{
                                t('households.aiProviders.reasoningEffortHigh')
                            }}</SelectItem>
                        </SelectContent>
                    </Select>
                </Field>
                <p
                    class="self-end font-caption text-caption text-muted-foreground"
                >
                    {{ t('households.aiProviders.reasoningHint') }}
                </p>
            </div>
        </section>

        <section class="flex flex-col gap-2">
            <span class="font-label text-label-md text-foreground">
                {{ t('households.aiProviders.privacySection') }}
            </span>
            <p
                v-if="props.errors?.privacy_level"
                class="font-caption text-caption text-destructive"
                role="alert"
            >
                {{ props.errors?.privacy_level }}
            </p>
            <div
                class="grid grid-cols-2 gap-2"
                role="radiogroup"
                :aria-label="t('households.aiProviders.privacyLevel')"
            >
                <button
                    v-for="option in privacyOptions"
                    :key="option.value"
                    type="button"
                    role="radio"
                    :aria-checked="provider.privacy_level === option.value"
                    :class="[
                        'flex items-center gap-2 rounded-md border px-3 py-2.5 text-left font-label text-caption text-foreground transition-colors',
                        provider.privacy_level === option.value
                            ? 'border-primary bg-secondary'
                            : 'border-border bg-card hover:bg-secondary/50',
                    ]"
                    @click="provider.privacy_level = option.value"
                >
                    <component
                        :is="option.icon"
                        class="size-4 shrink-0"
                        :class="
                            provider.privacy_level === option.value
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                        aria-hidden="true"
                    />
                    {{ t(`households.aiProviders.${option.key}`) }}
                </button>
            </div>
        </section>

        <section class="flex flex-col gap-2">
            <span class="font-label text-label-md text-foreground">
                {{ t('households.aiProviders.fallbackPolicy') }}
            </span>
            <p
                v-if="props.errors?.fallback_policy"
                class="font-caption text-caption text-destructive"
                role="alert"
            >
                {{ props.errors?.fallback_policy }}
            </p>
            <div
                class="grid grid-cols-1 gap-2 sm:grid-cols-3"
                role="radiogroup"
                :aria-label="t('households.aiProviders.fallbackPolicy')"
            >
                <button
                    v-for="option in fallbackOptions"
                    :key="option.value"
                    type="button"
                    role="radio"
                    :aria-checked="provider.fallback_policy === option.value"
                    :class="[
                        'flex items-center gap-2 rounded-md border px-3 py-2.5 text-left font-label text-caption text-foreground transition-colors',
                        provider.fallback_policy === option.value
                            ? 'border-primary bg-secondary'
                            : 'border-border bg-card hover:bg-secondary/50',
                    ]"
                    @click="provider.fallback_policy = option.value"
                >
                    <component
                        :is="option.icon"
                        class="size-4 shrink-0"
                        :class="
                            provider.fallback_policy === option.value
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                        aria-hidden="true"
                    />
                    {{ t(`households.aiProviders.${option.key}`) }}
                </button>
            </div>
        </section>

        <section class="flex flex-col gap-2">
            <span class="font-label text-label-md text-foreground">
                {{ t('households.aiProviders.modulesSection') }}
            </span>
            <p class="font-caption text-caption text-muted-foreground">
                {{ t('households.aiProviders.modulesCapabilitiesHint') }}
            </p>
            <p
                v-if="moduleErrors.length > 0"
                class="font-caption text-caption text-destructive"
                role="alert"
            >
                {{ moduleErrors.join(' ') }}
            </p>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="module in availableModules"
                    :key="module"
                    type="button"
                    :aria-pressed="provider.modules.includes(module)"
                    :class="[
                        'inline-flex h-8 items-center gap-1.5 rounded-full border px-3 font-label text-caption transition-colors',
                        provider.modules.includes(module)
                            ? 'border-primary bg-accent text-accent-foreground'
                            : 'border-border bg-card text-foreground hover:bg-secondary',
                    ]"
                    @click="toggleModule(module)"
                >
                    <Check
                        v-if="provider.modules.includes(module)"
                        class="size-3.5"
                        aria-hidden="true"
                    />
                    {{ t(`households.aiProviders.modules.${module}`) }}
                </button>
            </div>
        </section>
    </div>
</template>
