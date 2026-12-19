import { Head } from '@inertiajs/react';
import React from 'react';
import type { SeoMeta } from '@/types/my-type/seo';

interface SeoHeadProps {
    seo?: SeoMeta;
    fallbackTitle: string;
}

export const SeoHead: React.FC<SeoHeadProps> = ({ seo, fallbackTitle }) => {
    const title = seo?.title || fallbackTitle;

    return (
        <Head title={title}>
            {seo?.description && (
                <meta
                    head-key="description"
                    name="description"
                    content={seo.description}
                />
            )}
            {seo?.robots && (
                <meta head-key="robots" name="robots" content={seo.robots} />
            )}
            {seo?.canonical && (
                <link
                    head-key="canonical"
                    rel="canonical"
                    href={seo.canonical}
                />
            )}
            {seo?.type && (
                <meta
                    head-key="og:type"
                    property="og:type"
                    content={seo.type}
                />
            )}
            {seo?.locale && (
                <meta
                    head-key="og:locale"
                    property="og:locale"
                    content={seo.locale}
                />
            )}
            {seo?.site_name && (
                <meta
                    head-key="og:site_name"
                    property="og:site_name"
                    content={seo.site_name}
                />
            )}
            <meta head-key="og:title" property="og:title" content={title} />
            {seo?.description && (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={seo.description}
                />
            )}
            {seo?.canonical && (
                <meta
                    head-key="og:url"
                    property="og:url"
                    content={seo.canonical}
                />
            )}
            {seo?.image && (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={seo.image}
                />
            )}
            {seo?.image_alt && (
                <meta
                    head-key="og:image:alt"
                    property="og:image:alt"
                    content={seo.image_alt}
                />
            )}
            {seo?.published_time && (
                <meta
                    head-key="article:published_time"
                    property="article:published_time"
                    content={seo.published_time}
                />
            )}
            {seo?.modified_time && (
                <meta
                    head-key="article:modified_time"
                    property="article:modified_time"
                    content={seo.modified_time}
                />
            )}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content="summary_large_image"
            />
            <meta
                head-key="twitter:title"
                name="twitter:title"
                content={title}
            />
            {seo?.description && (
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={seo.description}
                />
            )}
            {seo?.image && (
                <meta
                    head-key="twitter:image"
                    name="twitter:image"
                    content={seo.image}
                />
            )}
        </Head>
    );
};
