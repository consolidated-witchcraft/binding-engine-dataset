<?php

declare(strict_types=1);

$dataset = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
foreach ($dataset['claims'] as $claim) {
    $assertion = $claim['projection']['originatingAssertion'];
    $context = $assertion['sourceContext'];
    printf("%s = %s (%s@%s, bytes %d..%d)\n", $claim['key'], $claim['value'],
        $context['documentId'], $context['revisionId'], $assertion['sourceSpan']['start'], $assertion['sourceSpan']['end']);
}
