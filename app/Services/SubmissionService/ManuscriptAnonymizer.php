<?php

namespace App\Services\SubmissionService;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use DomainException;
use RuntimeException;
use ZipArchive;

/**
 * Builds the blind-review copy of a .docx manuscript
 * (pattern: public/images/with out author.docx):
 *  - keeps the title (first paragraph with text)
 *  - removes everything between the title and the Abstract heading (authors,
 *    affiliations, emails, ORCID, ...)
 *  - turns on continuous line numbering
 *  - clears author names from document metadata, comments and tracked changes
 *
 * DomainException  = the document cannot be processed (show to the author).
 * RuntimeException = server-side failure.
 */
class ManuscriptAnonymizer
{
    private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    // Inline "Abstract", "Abstract:", "Abstract: text..." also count
    private const ABSTRACT_PREFIX = '/^abstract\b/';

    // Fallback start headings when there is no Abstract heading (whole paragraph)
    private const FALLBACK_HEADINGS = [
        'background',
        'introduction',
        'methods',
        'methodology',
        'materials and methods',
        'results',
        'discussion',
        'conclusion',
        'keywords',
    ];

    // sectPr children that must come AFTER w:lnNumType (OOXML schema order)
    private const AFTER_LNNUM = [
        'pgNumType', 'cols', 'formProt', 'vAlign', 'noEndnote', 'titlePg',
        'textDirection', 'bidi', 'rtlGutter', 'docGrid', 'printerSettings', 'sectPrChange',
    ];

    public function anonymize(string $sourcePath, string $outputPath): void
    {
        if (!copy($sourcePath, $outputPath)) {
            throw new RuntimeException('Unable to create the anonymous manuscript file.');
        }

        try {
            $this->process($outputPath);
        } catch (\Throwable $e) {
            @unlink($outputPath);
            throw $e;
        }
    }

    private function process(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new DomainException('The manuscript is not a valid .docx file.');
        }

        try {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml === false) {
                throw new DomainException('The manuscript is not a valid .docx file.');
            }

            $dom = $this->loadXml($xml);
            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', self::W);

            $this->removeAuthorBlock($xpath);
            $this->enableLineNumbers($dom, $xpath);

            $zip->addFromString('word/document.xml', $this->anonymizeAuthorAttributes($dom->saveXML()));

            $this->cleanOtherParts($zip);
        } finally {
            if ($zip->close() !== true) {
                throw new RuntimeException('Unable to save the anonymous manuscript file.');
            }
        }
    }

    private function loadXml(string $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        // LIBXML_NONET: never fetch anything from the network while parsing
        $loaded = $dom->loadXML($xml, LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            throw new DomainException('The manuscript could not be read. Please re-save it as .docx and upload again.');
        }

        return $dom;
    }

    /**
     * Remove every body block between the title and the first start heading.
     */
    private function removeAuthorBlock(DOMXPath $xpath): void
    {
        $body = $xpath->query('/w:document/w:body')->item(0);
        if (!$body) {
            throw new DomainException('The manuscript has no body text.');
        }

        // Snapshot: we change the tree while walking it
        $blocks = [];
        foreach ($body->childNodes as $node) {
            if ($node instanceof DOMElement) {
                $blocks[] = $node;
            }
        }

        $titleFound = false;
        $startFound = false;
        $toRemove = [];

        foreach ($blocks as $block) {
            // Final section properties of the document: never touch
            if ($block->namespaceURI === self::W && $block->localName === 'sectPr') {
                continue;
            }

            $text = $this->blockText($xpath, $block);

            if (!$titleFound) {
                // Keep everything up to and including the title
                if ($text !== '') {
                    $titleFound = true;
                }
                continue;
            }

            if ($this->isStartHeading($text)) {
                $startFound = true;
                break;
            }

            // Author names, affiliations, emails, empty lines, logos, tables ...
            $toRemove[] = $block;
        }

        if (!$titleFound || !$startFound) {
            // Without a start heading we would delete the whole manuscript
            throw new DomainException(
                'Could not find the "Abstract" heading in the manuscript. '
                . 'Please put the Abstract heading after the author information and upload again.'
            );
        }

        foreach ($toRemove as $block) {
            if ($xpath->query('.//w:sectPr', $block)->length > 0) {
                // Paragraph carries a section break: keep its properties, drop its content
                foreach (iterator_to_array($block->childNodes) as $child) {
                    if (!($child instanceof DOMElement && $child->localName === 'pPr')) {
                        $block->removeChild($child);
                    }
                }
                continue;
            }

            $block->parentNode->removeChild($block);
        }
    }

    private function blockText(DOMXPath $xpath, DOMNode $block): string
    {
        $text = '';
        foreach ($xpath->query('.//w:t', $block) as $t) {
            $text .= $t->nodeValue;
        }

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function isStartHeading(string $text): bool
    {
        $t = mb_strtolower(trim($text));

        // Drop numbering like "1.", "1.1", "I."
        $t = trim(preg_replace('/^(\d+(\.\d+)*\.?|[ivx]+\.)\s*/u', '', $t));

        if (preg_match(self::ABSTRACT_PREFIX, $t)) {
            return true;
        }

        foreach (self::FALLBACK_HEADINGS as $heading) {
            if ($t === $heading || $t === $heading . ':') {
                return true;
            }
        }

        return false;
    }

    /**
     * Continuous line numbers on every section:
     * <w:lnNumType w:countBy="1" w:restart="continuous"/>
     */
    private function enableLineNumbers(DOMDocument $dom, DOMXPath $xpath): void
    {
        foreach ($xpath->query('//w:sectPr') as $sectPr) {
            foreach (iterator_to_array($xpath->query('./w:lnNumType', $sectPr)) as $old) {
                $sectPr->removeChild($old);
            }

            $lnNum = $dom->createElementNS(self::W, 'w:lnNumType');
            $lnNum->setAttributeNS(self::W, 'w:countBy', '1');
            $lnNum->setAttributeNS(self::W, 'w:restart', 'continuous');

            // Insert at the schema position, or Word reports the file as damaged
            $before = null;
            foreach ($sectPr->childNodes as $child) {
                if ($child instanceof DOMElement && in_array($child->localName, self::AFTER_LNNUM, true)) {
                    $before = $child;
                    break;
                }
            }

            $before ? $sectPr->insertBefore($lnNum, $before) : $sectPr->appendChild($lnNum);
        }
    }

    /**
     * Names on comments and tracked changes (w:author / w:initials).
     */
    private function anonymizeAuthorAttributes(string $xml): string
    {
        $xml = preg_replace('/\bw:author="[^"]*"/', 'w:author="Anonymous"', $xml);

        return preg_replace('/\bw:initials="[^"]*"/', 'w:initials="A"', $xml);
    }

    /**
     * Metadata (creator, last modified by, company) and author names in
     * comments / footnotes / headers.
     */
    private function cleanOtherParts(ZipArchive $zip): void
    {
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }

        foreach ($names as $name) {
            if ($name === 'word/document.xml') {
                continue; // already written
            }

            if ($name === 'docProps/core.xml') {
                $xml = $zip->getFromName($name);
                $xml = preg_replace('#<dc:creator>.*?</dc:creator>#s', '<dc:creator></dc:creator>', $xml);
                $xml = preg_replace('#<cp:lastModifiedBy>.*?</cp:lastModifiedBy>#s', '<cp:lastModifiedBy></cp:lastModifiedBy>', $xml);
                $zip->addFromString($name, $xml);
                continue;
            }

            if ($name === 'docProps/app.xml') {
                $xml = $zip->getFromName($name);
                $xml = preg_replace('#<Company>.*?</Company>#s', '<Company></Company>', $xml);
                $xml = preg_replace('#<Manager>.*?</Manager>#s', '<Manager></Manager>', $xml);
                $zip->addFromString($name, $xml);
                continue;
            }

            if (preg_match('#^word/[^/]+\.xml$#', $name)) {
                $xml = $zip->getFromName($name);
                if ($xml !== false && str_contains($xml, 'w:author=')) {
                    $zip->addFromString($name, $this->anonymizeAuthorAttributes($xml));
                }
            }
        }
    }
}
