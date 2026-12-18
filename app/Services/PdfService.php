<?php

namespace App\Services;

use Symfony\Component\Process\Process;

/**
 * 用无头 Chromium 把打印样式的 HTML 转成 PDF。
 * 选它而不是 dompdf，是因为服务器上只有 Noto CJK 的 .ttc，dompdf 对 ttc 支持不好。
 */
class PdfService
{
    public function fromHtml(string $html): string
    {
        $htmlPath = tempnam(sys_get_temp_dir(), 'pdf_src_') . '.html';
        $pdfPath = tempnam(sys_get_temp_dir(), 'pdf_out_') . '.pdf';

        file_put_contents($htmlPath, $html);

        $binary = $this->binary();

        $process = new Process([
            $binary,
            '--headless',
            '--no-sandbox',
            '--disable-gpu',
            '--disable-dev-shm-usage',
            '--no-pdf-header-footer',
            '--print-to-pdf=' . $pdfPath,
            'file://' . $htmlPath,
        ]);

        $process->setTimeout(60);
        $process->run();

        @unlink($htmlPath);

        if (! is_file($pdfPath) || filesize($pdfPath) < 1000) {
            throw new \RuntimeException('PDF 生成失败：' . mb_substr($process->getErrorOutput() ?: $process->getOutput(), 0, 300));
        }

        return $pdfPath;
    }

    private function binary(): string
    {
        foreach (['/usr/local/bin/chromium', '/usr/bin/chromium', '/usr/bin/google-chrome'] as $candidate) {
            if (is_executable($candidate)) {
                return $candidate;
            }
        }

        return 'chromium';
    }
}
