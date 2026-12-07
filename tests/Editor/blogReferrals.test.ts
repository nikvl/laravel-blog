import { act, createElement } from 'react';
import { createRoot } from 'react-dom/client';
import { expect, it, vi } from 'vitest';
import BlogReferrals from '../../resources/js/Pages/Admin/BlogReferrals';

it('copies a tagged article URL without losing existing query parameters', async () => {
    vi.stubGlobal('IS_REACT_ACT_ENVIRONMENT', true);
    const writeText = vi.fn().mockResolvedValue(undefined);
    vi.stubGlobal('navigator', Object.create(navigator, { clipboard: { value: { writeText } } }));
    const container = document.createElement('div');
    document.body.append(container);
    const root = createRoot(container);

    try {
        await act(async () => root.render(createElement(BlogReferrals, {
            url: 'https://example.com/blog/article?lang=ru', stats: [],
        })));
        const [source, campaign, output] = container.querySelectorAll('input');
        const button = container.querySelector('button')!;
        expect(button.disabled).toBe(true);

        const setValue = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')!.set!;
        function fill(input: HTMLInputElement, value: string) {
            setValue.call(input, value);
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }

        await act(async () => {
            fill(source, 'VC.RU');
            fill(campaign, 'bad tag');
        });
        expect(button.disabled).toBe(true);

        await act(async () => fill(campaign, 'Spring-Release'));
        expect(button.disabled).toBe(false);
        expect(output.value).toBe('https://example.com/blog/article?lang=ru&utm_source=vc.ru&utm_campaign=spring-release');
        await act(async () => button.click());
        expect(writeText).toHaveBeenCalledWith(output.value);
        expect(container.querySelector('[role="status"]')?.textContent).toBe('Ссылка скопирована.');
    } finally {
        await act(async () => root.unmount());
        container.remove();
        vi.unstubAllGlobals();
    }
});
