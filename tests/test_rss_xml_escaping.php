<?php
/**
 * Verification: RSS text escaping must remain valid XML (no HTML named entities).
 * Run: php tests/test_rss_xml_escaping.php
 * Kept outside the web root (html/) so it is never served once deployed.
 */

function rss_xml_escape(string $value): string
{
	return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

$samples = [
	"Curly apostrophe: it’s broken",
	"Accented: café résumé naïve",
	'XML specials: <tag> & "quotes" \'apos\'',
	"Plain ASCII repo name",
];

$failures = 0;

foreach ($samples as $sample) {
	$legacy = htmlentities($sample, ENT_QUOTES | ENT_HTML401, 'UTF-8');
	$fixed = rss_xml_escape($sample);

	if (preg_match('/&(?!(?:amp|lt|gt|apos|quot);)[a-zA-Z]+;/', $fixed)) {
		fwrite(STDERR, "FAIL: named entity in XML escape for: {$sample}\n  got: {$fixed}\n");
		$failures++;
	}

	$xml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel>'
		. '<title>' . $fixed . '</title>'
		. '<description>' . $fixed . '</description>'
		. '</channel></rss>';

	libxml_use_internal_errors(true);
	$parsed = simplexml_load_string($xml);
	$errors = libxml_get_errors();
	libxml_clear_errors();

	if ($parsed === false) {
		fwrite(STDERR, "FAIL: simplexml_load_string rejected feed for: {$sample}\n");
		foreach ($errors as $error) {
			fwrite(STDERR, '  ' . trim($error->message) . "\n");
		}
		$failures++;
		continue;
	}

	// Demonstrate the bug the fix addresses: legacy HTML named entities break XML.
	if (preg_match('/&(?!(?:amp|lt|gt|apos|quot);)[a-zA-Z]+;/', $legacy)) {
		$legacyXml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel>'
			. '<title>' . $legacy . '</title>'
			. '</channel></rss>';
		libxml_use_internal_errors(true);
		$legacyParsed = simplexml_load_string($legacyXml);
		libxml_clear_errors();
		if ($legacyParsed !== false) {
			fwrite(STDERR, "WARN: expected legacy htmlentities sample to be invalid XML: {$sample}\n");
		}
	}

	echo "OK: " . $sample . " => " . $fixed . "\n";
}

if ($failures > 0) {
	fwrite(STDERR, "\n{$failures} failure(s)\n");
	exit(1);
}

echo "\nAll RSS XML escaping checks passed.\n";
exit(0);
