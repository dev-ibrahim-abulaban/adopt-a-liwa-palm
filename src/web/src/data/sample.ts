/**
 * Sample content for the first prototype. It is replaced by the partner
 * family's real palms, photos and stories (Supabase tables farms and palms)
 * after the farm visit. Nothing here describes a real farm or family.
 */
import type { Locale } from "@/i18n/dictionaries";

type Text = Record<Locale, string>;

export type Palm = {
  id: string;
  number: number;
  variety: Text;
  about: Text;
};

export const sampleFarm = {
  name: { en: "Sample family farm, Liwa", ar: "مزرعة عائلية تجريبية، ليوا" } satisfies Text,
};

export const samplePalms: Palm[] = [
  {
    id: "khalas-1",
    number: 1,
    variety: { en: "Khalas", ar: "خلاص" },
    about: {
      en: "Soft golden dates with a caramel taste, among the best-known in the UAE.",
      ar: "تمر ذهبي طري بطعم الكراميل، من أشهر الأصناف في الإمارات.",
    },
  },
  {
    id: "lulu-2",
    number: 2,
    variety: { en: "Lulu", ar: "لولو" },
    about: {
      en: "Small, round and very sweet.",
      ar: "تمر صغير مدوّر وحلو جدًا.",
    },
  },
  {
    id: "khenaizi-3",
    number: 3,
    variety: { en: "Khenaizi", ar: "خنيزي" },
    about: {
      en: "Dark red dates that ripen early in the season.",
      ar: "تمر أحمر داكن ينضج مبكرًا في الموسم.",
    },
  },
  {
    id: "fard-4",
    number: 4,
    variety: { en: "Fard", ar: "فرض" },
    about: {
      en: "Dark dates that keep well for months.",
      ar: "تمر داكن يُحفظ جيدًا لشهور.",
    },
  },
  {
    id: "barhi-5",
    number: 5,
    variety: { en: "Barhi", ar: "برحي" },
    about: {
      en: "Eaten yellow and crunchy, or soft once ripe.",
      ar: "يؤكل أصفر مقرمشًا، أو طريًا بعد أن ينضج.",
    },
  },
  {
    id: "dabbas-6",
    number: 6,
    variety: { en: "Dabbas", ar: "دباس" },
    about: {
      en: "A common Emirati palm with a generous harvest.",
      ar: "صنف إماراتي منتشر بإنتاج وفير.",
    },
  },
];

export const findPalm = (id: string) => samplePalms.find((palm) => palm.id === id);
