<nav class="content-share" aria-label="{{ $isId ? 'Bagikan halaman ini' : 'Share this page' }}">
  <span class="content-share-label">{{ $isId ? 'Bagikan:' : 'Share:' }}</span>
  <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $isId ? 'Bagikan ke Facebook' : 'Share on Facebook' }}">
    <i class="bi bi-facebook" aria-hidden="true"></i><span>Facebook</span>
  </a>
  <a href="https://api.whatsapp.com/send?text={{ rawurlencode($shareTitle.' '.$shareUrl) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $isId ? 'Bagikan ke WhatsApp' : 'Share on WhatsApp' }}">
    <i class="bi bi-whatsapp" aria-hidden="true"></i><span>WhatsApp</span>
  </a>
  <a href="https://twitter.com/intent/tweet?url={{ rawurlencode($shareUrl) }}&amp;text={{ rawurlencode($shareTitle) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $isId ? 'Bagikan ke X' : 'Share on X' }}">
    <i class="bi bi-twitter-x" aria-hidden="true"></i><span>X</span>
  </a>
  <a href="https://t.me/share/url?url={{ rawurlencode($shareUrl) }}&amp;text={{ rawurlencode($shareTitle) }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $isId ? 'Bagikan ke Telegram' : 'Share on Telegram' }}">
    <i class="bi bi-telegram" aria-hidden="true"></i><span>Telegram</span>
  </a>
</nav>
