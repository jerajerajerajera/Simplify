{{-- Closes an email opened by open.blade.php: the end of the card and the footer under it, with $after (such as a
     link to stop announcement emails) after the footer. --}}
        </td></tr>
        <tr><td style="padding:14px 8px;text-align:center;font-size:12px;line-height:1.5;color:#71717a">
            {{ $look['footer'] }}@isset($after) {!! $after !!}@endisset
        </td></tr>
    </table>
</body>
