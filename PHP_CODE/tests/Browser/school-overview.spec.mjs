import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';

test('overview keeps zero scores distinct from missing results and resets the expense chart', async ({ page }) => {
    await page.setContent('<div id="school-overview" data-root="https://school.test" data-currency="₹">' +
        '<div class="so-chart" data-classes="[]"><button data-plot="expenses">Expenses</button>' +
        '<button data-plot="students">Enrollment</button><select id="so-year"><option>1</option></select>' +
        '<div id="so-total"></div><div id="so-detail"></div><div id="so-plot-title"></div><div id="so-plot"></div></div>' +
        '<select id="so-exam"><option data-year="1">Exam</option></select><div id="so-results"></div>' +
        '<select id="so-class"><option>1</option><option>2</option></select><div id="so-att"></div></div>');
    await page.evaluate(() => {
        window.fetch = async url => {
            let data;
            if (url.includes('/exams/')) data = [
                { class_name: 'Class A', total_students: 0, pass_students: 0 },
                { class_name: 'Class B', total_students: 8, pass_students: 0 },
            ];
            if (url.includes('/expense/')) data = { expense_months: ['May','June'], expense_amount: [200, 50] };
            if (url.includes('/attendance/')) data = url.endsWith('/1') ?
                { records: 10, present: 7, absent: 3 } : { records: 0, present: 0, absent: 0 };
            return Response.json({ data });
        };
    });
    await page.addScriptTag({ content: readFileSync('public/assets/js/school-overview.js', 'utf8') });
    await expect(page.locator('#so-results')).toContainText('No results');
    await expect(page.locator('#so-results')).toContainText('0 of 8 passed · 0%');
    await expect(page.locator('#so-att')).toContainText('70%');
    await page.selectOption('#so-class', '2');
    await expect(page.locator('#so-att')).toContainText('No attendance recorded');
    await page.getByText('Expenses').click();
    await expect(page.locator('#so-total')).toHaveText('₹ 250 spent');
    await page.locator('.so-column').last().click();
    await expect(page.locator('#so-detail')).toHaveText('June · ₹ 50');
    await page.getByText('Enrollment').click();
    await expect(page.locator('#so-plot')).toContainText('No classes available');
    await expect(page.locator('#so-detail')).toBeEmpty();
});
