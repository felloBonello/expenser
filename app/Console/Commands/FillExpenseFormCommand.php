<?php

namespace App\Console\Commands;

use App\Models\ExpenseJob;
use App\Services\GoogleFormAutomation;
use Illuminate\Console\Command;

class FillExpenseFormCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'expense:fill-form {job : The ID of the job containing receipts to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically fill expense forms for all receipts in a job';

    /**
     * Execute the console command.
     */
    public function handle(GoogleFormAutomation $automation): int
    {
        $jobId = $this->argument('job');

        // Find the expense job with its receipts
        $expenseJob = ExpenseJob::with('receipts')->find($jobId);

        if (! $expenseJob) {
            $this->error("Expense job with ID {$jobId} not found.");

            return self::FAILURE;
        }

        if ($expenseJob->receipts->isEmpty()) {
            $this->error("Expense job #{$expenseJob->id} has no receipts.");

            return self::FAILURE;
        }

        $this->info("Processing expense job #{$expenseJob->id} with {$expenseJob->receipts->count()} receipt(s)...");
        $this->newLine();

        // Copy all receipt images to Desktop
        $this->info('Copying receipt images to Desktop for manual upload...');
        $copiedFiles = [];

        foreach ($expenseJob->receipts as $index => $receipt) {
            try {
                $desktopPath = $automation->copyReceiptToAccessibleLocation($receipt);
                $copiedFiles[] = $desktopPath;
                $this->info("  ✓ Receipt #{$receipt->id} copied to: {$desktopPath}");
            } catch (\Exception $e) {
                $this->error("  ✗ Failed to copy receipt #{$receipt->id}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info('Processing receipts sequentially...');
        $this->info('The browser will automatically detect when each form is submitted.');
        $this->newLine();

        // Process each receipt in the job sequentially
        try {
            foreach ($expenseJob->receipts as $index => $receipt) {
                $receiptNum = $index + 1;
                $totalReceipts = $expenseJob->receipts->count();

                $this->info('═══════════════════════════════════════════════════════════');
                $this->info("Receipt {$receiptNum} of {$totalReceipts}");
                $this->info('═══════════════════════════════════════════════════════════');
                $this->info("  ID: #{$receipt->id}");
                $this->info("  Vendor: {$receipt->parsed_data['vendor']}");
                $this->info("  Total: \${$receipt->parsed_data['total']}");
                $this->info("  Image: receipt_{$receipt->parsed_data['date']}_job_{$receipt->expense_job_id}_receipt_{$receipt->id}.*");
                $this->newLine();

                // Fill the form
                $automation->fillExpenseForm($receipt);

                // Wait for automatic form submission detection
                $this->warn('📎 Manually upload the receipt image and submit the form.');
                if ($receiptNum === $totalReceipts) {
                    $this->info('This is the last receipt - browser will close after submission.');
                }

                $automation->waitForFormSubmission();
                $this->newLine();
            }

            $this->newLine();
            $this->info('✓ All receipts processed successfully!');

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to fill forms: {$e->getMessage()}");

            return self::FAILURE;
        } finally {
            $automation->close();
        }
    }
}
