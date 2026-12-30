{{-- Test file for .semgrep/innerhtml.yaml. It is never shown on the website. --}}
{{-- "ruleid" = the rule must warn on the next line. "ok" = it must not warn. --}}
<script>
    // ruleid: innerhtml-unescaped-value
    list.innerHTML = `<p>${comment.body}</p>`;

    // ok: innerhtml-unescaped-value
    list.innerHTML = `<p>${escapeHtml(comment.body)}</p>`;

    list.innerHTML = comments.map(comment => {
        const name = comment.user.name;
        return `
            // ruleid: innerhtml-unescaped-value
            <b>${name}</b>
            // ok: innerhtml-unescaped-value
            <p>${escapeHtml(comment.body)}</p>
        `;
    }).join('');

    // ruleid: innerhtml-unescaped-value
    list.innerHTML = '<p>' + comment.body + '</p>';

    // ok: innerhtml-unescaped-value
    list.innerHTML = '<p>' + escapeHtml(comment.body) + '</p>';

    // ruleid: innerhtml-unescaped-value
    list.innerHTML = comment.body;

    // ok: innerhtml-unescaped-value
    list.innerHTML = '<p>No comments yet</p>';

    // ok: innerhtml-unescaped-value
    list.textContent = comment.body;

    // ok: innerhtml-unescaped-value
    fetch(`/news/${newsId}`);
</script>
