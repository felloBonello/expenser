<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Models\ExpenseJob;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Schema\ArraySchema;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\StringSchema;
use Prism\Prism\ValueObjects\Media\Image;
use Prism\Prism\ValueObjects\Messages\UserMessage;

class ReceiptController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(StoreReceiptRequest $request)
    {
        // Check if adding to existing job or creating new one
        if ($request->has('job_id') && $request->input('job_id')) {
            $expenseJob = ExpenseJob::findOrFail($request->input('job_id'));
        } else {
            // Create a new expense job for this batch of receipts
            $expenseJob = ExpenseJob::create([
                'name' => 'Receipt batch '.now()->format('Y-m-d H:i:s'),
            ]);
        }

        // Define the JSON schema for structured output using Prism Schema classes
        $itemSchema = new ObjectSchema(
            name: 'item',
            description: 'A line item from the receipt',
            properties: [
                new StringSchema('name', 'The item name'),
                new NumberSchema('quantity', 'The quantity purchased', nullable: true),
                new NumberSchema('price', 'The item price'),
            ],
            requiredFields: ['name', 'quantity', 'price']
        );

        $schema = new ObjectSchema(
            name: 'receipt_data',
            description: 'Structured receipt data',
            properties: [
                new StringSchema('vendor', 'The name of the vendor/store'),
                new StringSchema('date', 'The date of the purchase in YYYY-MM-DD format'),
                new StringSchema('time', 'The time of purchase if available', nullable: true),
                new ArraySchema('items', 'List of items purchased', items: $itemSchema),
                new NumberSchema('subtotal', 'The subtotal before tax', nullable: true),
                new NumberSchema('tax', 'The tax amount', nullable: true),
                new NumberSchema('total', 'The total amount paid'),
                new StringSchema('payment_method', 'The payment method used', nullable: true),
            ],
            requiredFields: ['vendor', 'date', 'time', 'items', 'subtotal', 'tax', 'total', 'payment_method']
        );

        $receipts = [];

        // Process each uploaded image
        foreach ($request->file('images') as $imageFile) {
            // Store the uploaded image
            $path = $imageFile->store('receipts', 'public');

            // Create the image from storage path
            $image = Image::fromStoragePath($path, 'public');

            // Use Prism to process the receipt image with GPT-4o
            $response = Prism::structured()
                ->using(Provider::OpenAI, 'gpt-4o')
                ->withMessages([
                    new UserMessage(
                        'Extract all relevant information from this receipt image. '
                        .'Ensure all monetary values are numeric (not strings). '
                        .'Return the data in the specified JSON format.',
                        [$image]
                    ),
                ])
                ->withSchema($schema)
                ->withMaxTokens(2000)
                ->asStructured();

            // Get the structured data from the response
            $parsedData = $response->structured;

            // Create the receipt record
            $receipt = Receipt::create([
                'expense_job_id' => $expenseJob->id,
                'image_path' => $path,
                'parsed_data' => $parsedData,
            ]);

            $receipts[] = $receipt;
        }

        // Reload the expense job with all its receipts
        $expenseJob->load('receipts');

        // Return the expense job and all receipts back to Inertia as props
        return Inertia::render('Receipts/Upload', [
            'job' => $expenseJob->toArray(),
            'receipts' => $receipts,
        ]);
    }

    /**
     * Delete a receipt and its associated image.
     */
    public function destroy(Receipt $receipt): RedirectResponse
    {
        $jobId = $receipt->expense_job_id;

        // Delete the image file from storage
        if (Storage::disk('public')->exists($receipt->image_path)) {
            Storage::disk('public')->delete($receipt->image_path);
        }

        // Delete the receipt record
        $receipt->delete();

        return redirect()->route('jobs.edit', $jobId)
            ->with('success', 'Receipt deleted successfully.');
    }
}
