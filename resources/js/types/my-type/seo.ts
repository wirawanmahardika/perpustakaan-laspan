export interface SeoMeta {
    title: string;
    description: string;
    canonical: string;
    robots: string;
    type: string;
    image: string;
    image_alt?: string;
    site_name: string;
    locale: string;
    published_time?: string | null;
    modified_time?: string | null;
    json_ld?: Array<Record<string, unknown>>;
}
