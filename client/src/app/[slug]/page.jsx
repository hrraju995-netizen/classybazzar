import { notFound } from "next/navigation";
import { getPage } from "@/lib/api/misc";
import SubBanner from "@/components/SubBanner";
import FaqAccordion from "@/components/FaqAccordion";

export async function generateMetadata({ params }) {
  const { slug } = await params;

  try {
    const page = await getPage(slug);
    return {
      title: page.metaTitle,
      description: page.metaDescription ?? undefined,
    };
  } catch {
    return { title: "Page not found" };
  }
}

/**
 * Automatically extract Q&A pairs from HTML body content when a page slug is `faq` / `faqs`
 * and structured repeater items haven't been added yet (e.g. `<p>what is your name?</p><p>my name is siam</p>`).
 */
function parseHtmlToFaqs(html = "") {
  if (!html) return [];
  const plainBlocks = html
    .replace(/<\/(p|h1|h2|h3|h4|li|div|br)\s*>/gi, "\n")
    .replace(/<br\s*\/?>/gi, "\n")
    .replace(/<[^>]+>/g, "")
    .split(/\n+/)
    .map((line) => line.replace(/&nbsp;/g, " ").replace(/&amp;/g, "&").replace(/&quot;/g, '"').replace(/&#39;/g, "'").trim())
    .filter(Boolean);

  const extracted = [];
  for (let i = 0; i < plainBlocks.length; i++) {
    const line = plainBlocks[i];
    if ((line.endsWith("?") || line.endsWith("？") || /^q[:.\s]/i.test(line)) && i + 1 < plainBlocks.length) {
      const answerLines = [];
      while (
        i + 1 < plainBlocks.length &&
        !plainBlocks[i + 1].endsWith("?") &&
        !plainBlocks[i + 1].endsWith("？") &&
        !/^q[:.\s]/i.test(plainBlocks[i + 1])
      ) {
        answerLines.push(plainBlocks[++i]);
      }
      if (answerLines.length > 0) {
        extracted.push({
          question: line.replace(/^q[:.\s]+/i, ""),
          answer: answerLines.join("\n").replace(/^a[:.\s]+/i, ""),
        });
      }
    }
  }
  return extracted;
}

const CmsPage = async ({ params }) => {
  const { slug } = await params;

  let page;
  try {
    page = await getPage(slug);
  } catch {
    notFound();
  }

  const structuredFaqs = Array.isArray(page.faqs) ? page.faqs.filter((f) => f?.question && f?.answer) : [];
  const isFaqPage = ["faq", "faqs", "frequently-asked-questions"].includes(String(slug).toLowerCase());
  const autoParsedFaqs = structuredFaqs.length === 0 && isFaqPage ? parseHtmlToFaqs(page.content || "") : [];
  const finalFaqs = structuredFaqs.length > 0 ? structuredFaqs : autoParsedFaqs;
  const showBodyHtml = !(autoParsedFaqs.length > 0 && structuredFaqs.length === 0);

  return (
    <>
      <SubBanner title={page.title} pageName={page.title} />
      <section className="container mx-auto px-4 md:px-0 py-10 md:py-16 space-y-10">
        {showBodyHtml && page.content && (
          <article
            className="prose prose-lg max-w-4xl mx-auto prose-headings:font-semibold prose-a:text-[var(--color-primary)]"
            dangerouslySetInnerHTML={{ __html: page.content }}
          />
        )}

        {finalFaqs.length > 0 && <FaqAccordion faqs={finalFaqs} />}
      </section>
    </>
  );
};

export default CmsPage;
