<div class="space-y-3 text-sm">
    <dl class="grid gap-2">
        <div>
            <dt class="font-semibold text-gray-700 dark:text-gray-300">پیام</dt>
            <dd>{{ $record->message }}</dd>
        </div>
        @if ($record->context)
            <div>
                <dt class="font-semibold text-gray-700 dark:text-gray-300">جزئیات (JSON)</dt>
                <dd>
                    <pre class="mt-1 max-h-96 overflow-auto rounded-lg bg-gray-100 p-3 text-xs direction-ltr dark:bg-gray-900">{{ json_encode($record->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </dd>
            </div>
        @endif
    </dl>
</div>