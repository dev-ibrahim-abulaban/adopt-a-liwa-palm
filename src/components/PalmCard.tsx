import Link from "next/link";
import type { Palm } from "@/data/sample";
import type { Dictionary, Locale } from "@/i18n/dictionaries";
import { PalmIcon } from "./PalmIcon";

export function PalmPicture({ className = "" }: { className?: string }) {
  // Placeholder until the real photo of each palm is uploaded.
  return (
    <div
      className={`flex items-center justify-center bg-gradient-to-b from-sky-100 to-amber-100 text-amber-800 ${className}`}
    >
      <PalmIcon className="h-1/2 w-1/2" />
    </div>
  );
}

export function PalmCard({
  palm,
  lang,
  dict,
}: {
  palm: Palm;
  lang: Locale;
  dict: Dictionary;
}) {
  return (
    <Link
      href={`/${lang}/palms/${palm.id}`}
      className="group overflow-hidden rounded-xl border border-stone-200 bg-white transition-shadow hover:shadow-md"
    >
      <PalmPicture className="aspect-[4/3]" />
      <div className="flex flex-col gap-1 p-4">
        <div className="flex items-center justify-between gap-2">
          <h3 className="font-semibold text-stone-900 group-hover:text-amber-900">
            {palm.variety[lang]} · {dict.palm.palm} {palm.number}
          </h3>
          <span className="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-500">
            {dict.palm.sampleBadge}
          </span>
        </div>
        <p className="text-sm text-stone-600">{palm.about[lang]}</p>
      </div>
    </Link>
  );
}
