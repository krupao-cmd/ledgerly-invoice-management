<template>
  <div class="min-h-screen">
    <header class="border-b border-black/8 bg-cream/85 backdrop-blur-xl">
      <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
        <NuxtLink to="/invoices" class="group flex items-center gap-3 font-semibold tracking-tight text-ink">
          <span class="grid size-10 -rotate-2 place-items-center rounded-[14px] bg-brand text-base font-bold text-white shadow-[0_6px_18px_rgb(36_83_61/0.2)] transition group-hover:rotate-0">L</span>
          <span>
            <span class="block leading-none">Ledgerly</span>
            <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.18em] text-stone-400">finance desk</span>
          </span>
        </NuxtLink>
        <nav class="flex items-center gap-2" aria-label="Основна навігація">
          <NuxtLink to="/invoices" class="hidden items-center gap-2 rounded-full bg-brand/8 px-4 py-2 text-sm font-semibold text-brand transition hover:bg-brand/13 sm:inline-flex">
            <span class="size-1.5 rounded-full bg-accent" />
            Інвойси
          </NuxtLink>
          <NuxtLink to="/invoices/create" class="inline-flex items-center gap-2 rounded-full bg-accent px-4 py-2 text-sm font-bold text-white shadow-[0_6px_18px_rgb(233_111_71/0.2)] transition hover:-translate-y-0.5 hover:bg-accent-dark">
            <span aria-hidden="true">＋</span>
            Створити
          </NuxtLink>
        </nav>
      </div>
    </header>
    <main class="mx-auto max-w-[1480px] px-5 py-8 sm:px-8 sm:py-12">
      <NuxtPage />
    </main>
  </div>
</template>
