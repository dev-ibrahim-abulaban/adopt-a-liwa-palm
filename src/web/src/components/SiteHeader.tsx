import Link from "next/link";
import type { ReactNode } from "react";
import type { Dictionary, Locale } from "@/i18n/dictionaries";
import { PalmIcon } from "./PalmIcon";

export const otherLocale = (lang: Locale): Locale => (lang === "en" ? "ar" : "en");

export function LanguageLink({
  href,
  lang,
  label,
}: {
  href: string;
  lang: Locale;
  label: string;
}) {
  return (
    <Link
      href={href}
      hrefLang={lang}
      lang={lang}
      className="rounded-full border border-stone-300 px-3 py-1 text-stone-700 hover:bg-stone-100"
    >
      {label}
    </Link>
  );
}

/**
 * `path` is the current page without the language, e.g. "".
 * Pages whose path depends on a route param pass `languageLink` instead.
 */
export function SiteHeader({
  lang,
  dict,
  path = "",
  languageLink,
}: {
  lang: Locale;
  dict: Dictionary;
  path?: string;
  languageLink?: ReactNode;
}) {
  const other = otherLocale(lang);

  return (
    <header className="h-16 shrink-0 border-b border-stone-200 bg-white">
      <div className="mx-auto flex h-full max-w-6xl items-center justify-between gap-4 px-4">
        <Link
          href={`/${lang}`}
          className="flex items-center gap-2 font-semibold text-amber-900"
        >
          <PalmIcon className="h-6 w-6" />
          <span>{dict.meta.title}</span>
        </Link>
        <nav className="flex items-center gap-3 text-sm">
          <Link
            href={`/${lang}#palms`}
            className="rounded-md px-2 py-1 text-stone-700 hover:bg-stone-100"
          >
            {dict.nav.palms}
          </Link>
          {languageLink ?? (
            <LanguageLink
              href={`/${other}${path}`}
              lang={other}
              label={dict.nav.switchTo}
            />
          )}
        </nav>
      </div>
    </header>
  );
}
