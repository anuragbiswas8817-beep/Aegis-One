<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Plugins\Events\Events;

use App\Plugins\Events\PluginEvent;

class KnowledgebaseEvent implements PluginEvent
{
    // Admin - categories

    /**
     * Callback: array categories, array pagination, array search.
     */
    public static function onKnowledgebaseCategoriesRetrieved(): string
    {
        return 'aegisone:admin:knowledgebase:categories:retrieved';
    }

    /**
     * Callback: array category.
     */
    public static function onKnowledgebaseCategoryRetrieved(): string
    {
        return 'aegisone:admin:knowledgebase:category:retrieved';
    }

    /**
     * Callback: array category, array created_by.
     */
    public static function onKnowledgebaseCategoryCreated(): string
    {
        return 'aegisone:admin:knowledgebase:category:created';
    }

    /**
     * Callback: array category, array updated_by.
     */
    public static function onKnowledgebaseCategoryUpdated(): string
    {
        return 'aegisone:admin:knowledgebase:category:updated';
    }

    /**
     * Callback: array category, array deleted_by.
     */
    public static function onKnowledgebaseCategoryDeleted(): string
    {
        return 'aegisone:admin:knowledgebase:category:deleted';
    }

    // Admin - articles

    /**
     * Callback: array articles, array pagination, array search.
     */
    public static function onKnowledgebaseArticlesRetrieved(): string
    {
        return 'aegisone:admin:knowledgebase:articles:retrieved';
    }

    /**
     * Callback: array article.
     */
    public static function onKnowledgebaseArticleRetrieved(): string
    {
        return 'aegisone:admin:knowledgebase:article:retrieved';
    }

    /**
     * Callback: array article, array created_by.
     */
    public static function onKnowledgebaseArticleCreated(): string
    {
        return 'aegisone:admin:knowledgebase:article:created';
    }

    /**
     * Callback: array article, array updated_by.
     */
    public static function onKnowledgebaseArticleUpdated(): string
    {
        return 'aegisone:admin:knowledgebase:article:updated';
    }

    /**
     * Callback: array article, array deleted_by.
     */
    public static function onKnowledgebaseArticleDeleted(): string
    {
        return 'aegisone:admin:knowledgebase:article:deleted';
    }

    /**
     * Callback: array articles, array reordered_by.
     */
    public static function onKnowledgebaseArticlesReordered(): string
    {
        return 'aegisone:admin:knowledgebase:articles:reordered';
    }

    // Admin - files & attachments

    /**
     * Callback: string filename, string url, array uploaded_by.
     */
    public static function onKnowledgebaseIconUploaded(): string
    {
        return 'aegisone:admin:knowledgebase:icon:uploaded';
    }

    /**
     * Callback: array article, array attachment, array uploaded_by.
     */
    public static function onKnowledgebaseAttachmentUploaded(): string
    {
        return 'aegisone:admin:knowledgebase:attachment:uploaded';
    }

    /**
     * Callback: array article, array attachments.
     */
    public static function onKnowledgebaseAttachmentsRetrieved(): string
    {
        return 'aegisone:admin:knowledgebase:attachments:retrieved';
    }

    /**
     * Callback: array article, array attachment, array deleted_by.
     */
    public static function onKnowledgebaseAttachmentDeleted(): string
    {
        return 'aegisone:admin:knowledgebase:attachment:deleted';
    }

    // Admin - tags

    /**
     * Callback: array article, array tags.
     */
    public static function onKnowledgebaseTagsRetrieved(): string
    {
        return 'aegisone:admin:knowledgebase:tags:retrieved';
    }

    /**
     * Callback: array article, array tag, array created_by.
     */
    public static function onKnowledgebaseTagCreated(): string
    {
        return 'aegisone:admin:knowledgebase:tag:created';
    }

    /**
     * Callback: array article, array tag, array deleted_by.
     */
    public static function onKnowledgebaseTagDeleted(): string
    {
        return 'aegisone:admin:knowledgebase:tag:deleted';
    }

    // User - knowledgebase

    /**
     * Callback: array categories, array pagination.
     */
    public static function onUserKnowledgebaseCategoriesRetrieved(): string
    {
        return 'aegisone:user:knowledgebase:categories:retrieved';
    }

    /**
     * Callback: array category.
     */
    public static function onUserKnowledgebaseCategoryRetrieved(): string
    {
        return 'aegisone:user:knowledgebase:category:retrieved';
    }

    /**
     * Callback: array articles, array pagination.
     */
    public static function onUserKnowledgebaseArticlesRetrieved(): string
    {
        return 'aegisone:user:knowledgebase:articles:retrieved';
    }

    /**
     * Callback: array article, array attachments, array tags, array|null user.
     */
    public static function onUserKnowledgebaseArticleRetrieved(): string
    {
        return 'aegisone:user:knowledgebase:article:retrieved';
    }

    /**
     * Callback: array category, array articles, array pagination.
     */
    public static function onUserKnowledgebaseCategoryArticlesRetrieved(): string
    {
        return 'aegisone:user:knowledgebase:category:articles:retrieved';
    }
}
