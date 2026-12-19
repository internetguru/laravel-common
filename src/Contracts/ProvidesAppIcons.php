<?php

namespace InternetGuru\LaravelCommon\Contracts;

/**
 * The icons a page links in its head and the web app manifest lists. Bind your
 * own implementation to serve icons from elsewhere, such as uploads.
 */
interface ProvidesAppIcons
{
    /**
     * Browser tab icons, in the order they are linked.
     *
     * @return list<array{href: string, type?: string, sizes?: string}>
     */
    public function favicons(): array;

    public function appleTouchIcon(): ?string;

    /**
     * Icons of the installed app.
     *
     * @return list<array{src: string, sizes: string, type: string, purpose?: string}>
     */
    public function manifestIcons(): array;
}
