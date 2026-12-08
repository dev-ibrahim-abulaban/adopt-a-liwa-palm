import Link from "next/link";
import { notFound } from "next/navigation";
import { lang as rootLang } from "next/root-params";
import { Suspense } from "react";
import { PalmPicture } from "@/components/PalmCard";
import { SiteFooter } from "@/components/SiteFooter";
import { LanguageLink, SiteHeader, otherLocale } from "@/components/SiteHeader";
import { findPalm, sampleFarm, samplePalms } from "@/data/sample";
import { getDictionary, hasLocale, type Dictionary, type Locale } from "@/i18n/dictionaries";

type Params = PageProps<"/[lang]/palms/[id]">["params"];

export function generateStaticParams() {
  return samplePalms.map((palm) => ({ id: palm.id }));
}

/**
 * The page shell is shared by every palm, so navigations stay instant.
 * Only the parts that need the palm id read it, inside Suspense.
 */
export default async function PalmPage({ params }: PageProps<"/[lang]/palms/[id]">) {
  const lang = await rootLang();
  if (!hasLocale(lang)) notFound();
  const dict = getDictionary(lang);
  const other = otherLocale(lang);

  return (
    <>
      <SiteHeader
        lang={lang}
        dict={dict}
        languageLink={
          <Suspense
            fallback={<LanguageLink href={`/${other}`} lang={other} label={dict.nav.switchTo} />}
          >
            <PalmLanguageLink params={params} lang={other} label={dict.nav.switchTo} />
          </Suspense>
        }
      />
      <main className="mx-auto w-full max-w-5xl flex-1 px-4 py-10">
        <Link href={`/${lang}#palms`} className="text-sm text-amber-800 hover:underline">
          {dict.palm.back}
        </Link>
        <div className="mt-6 grid gap-8 md:grid-cols-2">
          <PalmPicture className="aspect-square rounded-2xl" />
          <Suspense fallback={<PalmDetailsSkeleton />}>
            <PalmDetails params={params} lang={lang} dict={dict} />
          </Suspense>
        </div>
      </main>
      <SiteFooter dict={dict} />
    </>
  );
}

async function PalmLanguageLink({
  params,
  lang,
  label,
}: {
  params: Params;
  lang: Locale;
  label: string;
}) {
  const { id } = await params;
  return <LanguageLink href={`/${lang}/palms/${id}`} lang={lang} label={label} />;
}

async function PalmDetails({
  params,
  lang,
  dict,
}: {
  params: Params;
  lang: Locale;
  dict: Dictionary;
}) {
  const { id } = await params;
  const palm = findPalm(id);
  if (!palm) notFound();
  const text = dict.palm;

  return (
    <div className="flex flex-col gap-6">
      <div>
        <span className="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-500">
          {text.sampleBadge}
        </span>
        <h1 className="mt-3 text-3xl font-semibold text-stone-900">
          {palm.variety[lang]} · {text.palm} {palm.number}
        </h1>
        <p className="mt-3 text-stone-700">{palm.about[lang]}</p>
      </div>

      <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
        <dt className="text-stone-500">{text.variety}</dt>
        <dd className="text-stone-900">{palm.variety[lang]}</dd>
        <dt className="text-stone-500">{text.farm}</dt>
        <dd className="text-stone-900">{sampleFarm.name[lang]}</dd>
        <dt className="text-stone-500">{text.keeper}</dt>
        <dd className="text-stone-900">{text.keeperPending}</dd>
      </dl>

      <div>
        <button
          type="button"
          disabled
          className="w-full rounded-lg bg-amber-800 px-5 py-3 font-medium text-white disabled:cursor-not-allowed disabled:opacity-50"
        >
          {text.adopt}
        </button>
        <p className="mt-2 text-sm text-stone-500">{text.adoptPending}</p>
      </div>

      <section>
        <h2 className="font-semibold text-stone-900">{text.youGetTitle}</h2>
        <ul className="mt-2 list-disc space-y-1 ps-5 text-sm text-stone-700">
          {text.youGet.map((item) => (
            <li key={item}>{item}</li>
          ))}
        </ul>
      </section>
    </div>
  );
}

function PalmDetailsSkeleton() {
  return (
    <div className="flex animate-pulse flex-col gap-4" aria-hidden="true">
      <div className="h-5 w-16 rounded-full bg-stone-200" />
      <div className="h-9 w-2/3 rounded bg-stone-200" />
      <div className="h-4 w-full rounded bg-stone-200" />
      <div className="h-4 w-5/6 rounded bg-stone-200" />
      <div className="mt-4 h-12 w-full rounded-lg bg-stone-200" />
    </div>
  );
}
