<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import { computed } from 'vue';
import { useApi } from '~/../app/composables/useApi';
import { useAsyncData, useRoute, useRuntimeConfig, useHead, createError } from '#app';
import { useSiteTheme } from '~/../app/composables/useSiteTheme';
import { useStockImages } from '~/../app/composables/useStockImages';

definePageMeta({ layout: false });

const localePath = useLocalePath();
const { t, locale } = useI18n();
const route = useRoute();
const api = useApi();
const { slug, dark } = useSiteTheme();

// 1. DYNAMICKY KLIC A SLEDOVANI ZMEN
const {
  data: postData,
  error: postError,
  pending: postPending,
} = useAsyncData(
  () => `postDetail-${route.params.id}`,
  () =>
    api.blog
      .postDetail(route.params.id, locale.value)
      .then()
      .catch(() => {
        throw createError({
          statusCode: 404,
          statusMessage: 'Page Not Found',
        });
      }),
  {
    watch: [() => route.params.id, locale],
  },
);

// Opravena funkce (pridano .value u postData)
function canonicalUrl() {
  const appUrl = useRuntimeConfig().public.appUrl;
  let string = locale.value !== 'cs' ? `${appUrl}/${locale.value}` : appUrl;
  string += `/blog/${t('canonical.post')}`;
  string += postData.value && postData.value.id ? `/${postData.value.id}` : `/${route.params.id}`;
  string +=
    postData.value && postData.value.slug ? `/${postData.value.slug}` : `/${route.params.slug}`;

  return string;
}

// 2. REAKTIVNI METADATA PRES COMPUTED
const pageMeta = computed(() => {
  const defaultTitle = t('blog.title');
  const defaultDesc = t('blog.meta_description');

  return {
    title: postData.value?.name ? `${postData.value.name} | ${defaultTitle}` : defaultTitle,
    description: postData.value?.perex || postData.value?.description || defaultDesc,
    meta_title: postData.value?.meta_title || postData.value?.name || defaultTitle,
    meta_description: postData.value?.meta_description || postData.value?.perex || defaultDesc,
    id: route.params.id,
    slug: route.params.slug,
  };
});

const crumbs = computed(() => [
  { label: t('blog.title'), to: localePath('/blog') },
  { label: postData.value?.name ?? t('blog.title') },
]);

// 3. REAKTIVNI USEHEAD S FUNKCI
useHead(() => ({
  title: pageMeta.value.title,
  meta: [
    { name: 'description', content: pageMeta.value.description },
    { property: 'og:title', content: pageMeta.value.meta_title },
    { property: 'og:description', content: pageMeta.value.meta_description },
  ],
  link: [
    {
      rel: 'canonical',
      href: canonicalUrl(),
    },
  ],
}));
</script>

<template>
  <ThemeInnerLayout :slug="slug">
    <ThemeBreadcrumb
      :slug="slug"
      :title="postData?.name ?? t('blog.title')"
      subtitle="Blog"
      :crumbs="crumbs"
      :image="useStockImages().get(slug).hero"
    />

    <section class="section" :class="dark ? 'bg-neutral-950' : ''">
      <div class="container-x">
        <article
          v-if="!postPending && !postError && postData"
          class="reveal mx-auto max-w-4xl overflow-hidden rounded-3xl p-8 shadow-sm md:p-14"
          :class="dark ? 'bg-white/[0.04] ring-1 ring-white/10' : 'bg-white ring-1 ring-slate-100'"
        >
          <header class="mb-10">
            <div
              v-if="postData && postData.categories && postData.categories.length > 0"
              class="mb-6 flex flex-wrap items-center gap-3"
            >
              <NuxtLink
                v-for="(category, index) in postData.categories"
                :key="index"
                :to="
                  localePath({
                    name: 'blog-category-id-slug',
                    params: { id: category.id, slug: category.slug },
                  })
                "
                class="inline-block rounded-full bg-brand-pop px-4 py-1.5 text-sm font-semibold text-brand-ink transition-colors hover:bg-brand-pop/80"
              >
                {{ category.name }}
              </NuxtLink>
            </div>

            <h1
              class="text-4xl font-extrabold leading-tight md:text-5xl"
              :class="dark ? 'text-white' : 'text-brand-ink'"
            >
              {{ postData.name }}
            </h1>

            <div
              class="mt-8 flex items-center gap-4 border-t pt-6"
              :class="dark ? 'border-white/10' : 'border-slate-200'"
            >
              <div
                class="flex size-12 items-center justify-center rounded-xl text-brand-pop"
                :class="dark ? 'bg-white/10' : 'bg-brand-pop/10'"
              >
                <span class="material-symbols-outlined text-xl">edit_document</span>
              </div>
              <span
                class="text-xs font-semibold uppercase tracking-widest"
                :class="dark ? 'text-white/60' : 'text-brand-muted'"
              >
                {{ dayjs(postData.createdAt).format('DD.MM.YYYY') }}
              </span>
            </div>
          </header>

          <div v-if="postData.image" class="group mb-12 overflow-hidden rounded-2xl">
            <BaseImage
              :src="`/content/images/post/large/${postData.image}`"
              :alt="postData.name"
              class="aspect-video w-full object-cover transition-transform duration-700 group-hover:scale-105"
            />
          </div>

          <div
            class="article-content text-lg leading-relaxed"
            :class="dark ? 'is-dark text-white/70' : 'text-brand-muted'"
            v-html="sanitizeHtml(postData.text)"
          />
        </article>

        <div v-else-if="postPending" class="flex min-h-[40vh] items-center justify-center">
          <div
            class="size-16 animate-spin rounded-full border-4 border-brand-pop/20 border-t-brand-pop"
          ></div>
        </div>
      </div>
    </section>
  </ThemeInnerLayout>
</template>

<style scoped>
.article-content :deep(h2) {
  @apply mb-6 mt-12 text-3xl font-bold leading-tight text-brand-ink;
}

.article-content :deep(h3) {
  @apply mb-4 mt-10 text-2xl font-bold text-brand-ink;
}

.article-content :deep(p) {
  @apply mb-0;
}

.article-content :deep(a) {
  @apply font-semibold text-brand-pop underline decoration-brand-pop/40 decoration-2 underline-offset-4 transition-all hover:decoration-brand-pop;
}

.article-content :deep(ul) {
  @apply mb-0 list-inside list-disc space-y-2;
}

.article-content :deep(li) {
  @apply pl-2;
}

.article-content :deep(blockquote) {
  @apply my-8 rounded-r-xl border-l-4 border-brand-pop bg-brand-pop/5 p-6 text-xl italic;
}

.article-content :deep(img) {
  @apply my-10 h-auto max-w-full rounded-xl;
}

.article-content :deep(strong) {
  @apply font-bold text-brand-ink;
}

/* Dark theme overrides */
.article-content.is-dark :deep(h2),
.article-content.is-dark :deep(h3),
.article-content.is-dark :deep(strong) {
  @apply text-white;
}

.article-content.is-dark :deep(blockquote) {
  @apply border-brand-pop bg-white/[0.04] text-white/80;
}
</style>
