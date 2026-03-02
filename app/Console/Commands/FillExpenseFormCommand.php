<?php

namespace App\Console\Commands;

use App\Models\Receipt;
use App\Services\GoogleFormAutomation;
use Illuminate\Console\Command;

class FillExpenseFormCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'expense:fill-form {receipt : The ID of the receipt to use}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically fill the expense form with receipt data';

    /**
     * Execute the console command.
     */
    public function handle(GoogleFormAutomation $automation): int
    {
        $receiptId = $this->argument('receipt');

        // Find the receipt
        $receipt = Receipt::find($receiptId);

        if (! $receipt) {
            $this->error("Receipt with ID {$receiptId} not found.");

            return self::FAILURE;
        }

        $this->info("Filling expense form for receipt #{$receipt->id}...");
        $this->info("Vendor: {$receipt->parsed_data['vendor']}");
        $this->info("Total: \${$receipt->parsed_data['total']}");
        $this->newLine();

        try {
            $automation->fillExpenseForm($receipt);

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to fill form: {$e->getMessage()}");

            return self::FAILURE;
        } finally {
            $automation->close();
        }
    }
}
