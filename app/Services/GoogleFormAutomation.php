<?php

namespace App\Services;

use App\Models\Receipt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Panther\Client;

class GoogleFormAutomation
{
    protected Client $client;

    protected string $formUrl;

    protected bool $headless;

    public function __construct()
    {
        $this->formUrl = config('services.google_form.url');
        $this->headless = config('services.google_form.headless', false);
    }

    /**
     * Fill the expense form with receipt data
     */
    public function fillExpenseForm(Receipt $receipt): void
    {
        // Use a persistent Chrome profile directory to save login session
        $userDataDir = storage_path('playwright/chrome-profile');

        if (! file_exists($userDataDir)) {
            mkdir($userDataDir, 0755, true);
        }

        // Create a browser client with persistent session
        $this->client = Client::createChromeClient(null, [
            '--no-sandbox',
            '--disable-dev-shm-usage',
            "--user-data-dir={$userDataDir}",
            $this->headless ? '--headless' : '--start-maximized',
        ]);

        try {
            echo "Opening Google Form...\n";
            echo "If this is your first time, you may need to log in to Google.\n";
            echo "Your session will be saved for future runs.\n\n";

            // Navigate to the form
            $crawler = $this->client->request('GET', $this->formUrl);

            // Wait longer for initial page load and potential authentication
            echo "Waiting for form to load (this may take a moment if logging in)...\n";
            $this->client->waitFor('[role="listitem"]', 60);

            // Fill form fields by entry name
            $this->fillFieldByName('entry.345349578', 'Justin Bonello'); // Your Name
            $this->fillFieldByName('entry.2079353336', 'Friday Lunch'); // What was your purchase?
            $this->fillFieldByName('entry.1633473367', 'Chris'); // Who approved your expense?

            // Fill date fields
            $this->fillDateFieldByName($receipt->parsed_data['date'] ?? date('Y-m-d'));

            // Fill monetary fields
            $this->fillFieldByName('entry.1983126141', (string) ($receipt->parsed_data['subtotal'] ?? 0)); // Amount PreTax
            $this->fillFieldByName('entry.1730868375', (string) ($receipt->parsed_data['tax'] ?? 0)); // HST amount
            $this->fillFieldByName('entry.1459394326', (string) ($receipt->parsed_data['total'] ?? 0)); // Canadian $ Total
            $this->fillFieldByName('entry.1159095512', '0'); // US $amount

            // Fill additional information (textarea)
            $this->fillTextareaByName('entry.1415376204', 'Friday lunch');

            // Upload receipt image
            $this->uploadReceiptImageByName($receipt->image_path);

            // Check the email checkbox
            $this->checkEmailCheckboxByName();

            // Leave browser open for user review
            // Browser will stay open until user closes it
            echo "Form filled successfully! Review and submit manually.\n";
            echo "Press Ctrl+C when done to close the browser.\n";

            // Keep the script running
            while (true) {
                sleep(1);
            }
        } catch (\Exception $e) {
            throw new \Exception("Failed to fill form: {$e->getMessage()}");
        }
    }

    /**
     * Fill a field by its entry name
     */
    protected function fillFieldByName(string $entryName, string $value): void
    {
        try {
            // Extract entry ID from entry name (e.g., "entry.345349578" -> "345349578")
            $entryId = str_replace('entry.', '', $entryName);
            
            // Use JavaScript to find and fill the VISIBLE input associated with this entry
            $this->client->executeScript('
                // Find question container by entry ID in data-params
                const entryId = arguments[0];
                const allQuestions = document.querySelectorAll("[role=\"listitem\"] [data-params]");
                let questionContainer = null;
                
                for (const q of allQuestions) {
                    if (q.getAttribute("data-params").includes("[" + entryId + ",")) {
                        questionContainer = q.closest("[role=\"listitem\"]");
                        break;
                    }
                }
                
                if (!questionContainer) {
                    console.error("Could not find question container for entry: " + entryId);
                    return;
                }
                
                // Find the visible input field
                const visibleInput = questionContainer.querySelector("input.whsOnd.zHQkBf:not([type=\"hidden\"]):not([type=\"number\"])");
                if (!visibleInput) {
                    console.error("Could not find visible input in question");
                    return;
                }
                
                // Scroll into view and fill
                visibleInput.scrollIntoView({behavior: "instant", block: "center"});
                visibleInput.focus();
                visibleInput.value = "";
                visibleInput.value = arguments[1];
                visibleInput.dispatchEvent(new Event("input", {bubbles: true}));
                visibleInput.dispatchEvent(new Event("change", {bubbles: true}));
            ', [$entryId, $value]);
            
            // Small delay to ensure events are processed
            usleep(300000); // 300ms
            
            echo "Filled {$entryName}: {$value}\n";
        } catch (\Exception $e) {
            echo "Error filling '{$entryName}': {$e->getMessage()}\n";
        }
    }

    /**
     * Fill a textarea field by its entry name
     */
    protected function fillTextareaByName(string $entryName, string $value): void
    {
        try {
            // Extract entry ID from entry name
            $entryId = str_replace('entry.', '', $entryName);
            
            // Use JavaScript to find and fill the VISIBLE textarea
            $this->client->executeScript('
                // Find question container by entry ID in data-params
                const entryId = arguments[0];
                const allQuestions = document.querySelectorAll("[role=\"listitem\"] [data-params]");
                let questionContainer = null;
                
                for (const q of allQuestions) {
                    if (q.getAttribute("data-params").includes("[" + entryId + ",")) {
                        questionContainer = q.closest("[role=\"listitem\"]");
                        break;
                    }
                }
                
                if (!questionContainer) {
                    console.error("Could not find question container for entry: " + entryId);
                    return;
                }
                
                // Find the visible textarea
                const visibleTextarea = questionContainer.querySelector("textarea.KHxj8b.tL9Q4c");
                if (!visibleTextarea) {
                    console.error("Could not find visible textarea");
                    return;
                }
                
                // Scroll into view and fill
                visibleTextarea.scrollIntoView({behavior: "instant", block: "center"});
                visibleTextarea.focus();
                visibleTextarea.value = "";
                visibleTextarea.value = arguments[1];
                visibleTextarea.dispatchEvent(new Event("input", {bubbles: true}));
                visibleTextarea.dispatchEvent(new Event("change", {bubbles: true}));
            ', [$entryId, $value]);
            
            // Small delay to ensure events are processed
            usleep(300000); // 300ms
            
            echo "Filled {$entryName}: {$value}\n";
        } catch (\Exception $e) {
            echo "Error filling '{$entryName}': {$e->getMessage()}\n";
        }
    }


    /**
     * Upload the receipt image by entry name
     */
    protected function uploadReceiptImageByName(string $imagePath): void
    {
        try {
            $fullPath = Storage::disk('public')->path($imagePath);

            if (! file_exists($fullPath)) {
                echo "Warning: Receipt image not found at {$fullPath}\n";

                return;
            }

            // Use JavaScript to find the file input
            // Google Forms might hide it until the Add file button is clicked
            $result = $this->client->executeScript('
                // First, try to find the file input directly
                let fileInputs = document.querySelectorAll("input[type=\"file\"]");
                
                // If not found, click the "Add file" button which might reveal it
                if (fileInputs.length === 0) {
                    const addFileButton = document.querySelector("[jsname=\"mWZCyf\"], [aria-label=\"Add file\"]");
                    if (addFileButton) {
                        addFileButton.click();
                        // Wait a moment and try again
                        return "clicked";
                    }
                    console.error("No file inputs or Add file button found");
                    return false;
                }
                
                // Get the first file input
                const fileInput = fileInputs[0];
                
                // Make it visible and accessible
                fileInput.style.display = "block";
                fileInput.style.opacity = "1";
                fileInput.style.position = "relative";
                fileInput.style.visibility = "visible";
                fileInput.scrollIntoView({behavior: "instant", block: "center"});
                
                return true;
            ');
            
            // If we clicked the button, wait for the Google Picker modal to appear
            if ($result === 'clicked') {
                echo "Add file button clicked, waiting for picker modal...\n";
                sleep(3); // Wait 3 seconds for modal and iframe to load fully
                
                echo "\nNote: Google Forms uses a complex picker modal for file uploads.\n";
                echo "The file upload will need to be done manually.\n";
                echo "Please click the 'Add file' button in the browser and upload: {$fullPath}\n\n";
                
                // Since Google Picker is complex and in a cross-origin iframe,
                // it's more reliable to let the user upload manually
                // The browser will stay open for them to do this
                $result = false;
            }
            
            if ($result === true) {
                usleep(500000); // 500ms to ensure it's ready
                
                // Now find the file input using Panther and send the file path
                $fileInput = $this->client->getCrawler()->filter("input[type='file']")->first();
                
                if ($fileInput->count() > 0) {
                    $fileInput->sendKeys($fullPath);
                    echo "Uploaded receipt image\n";
                    
                    // Wait for upload to complete
                    sleep(3);
                } else {
                    echo "Warning: Could not find file upload field after making it visible\n";
                }
            } else {
                echo "Warning: Could not find file upload field\n";
            }
        } catch (\Exception $e) {
            echo "Error uploading receipt: {$e->getMessage()}\n";
        }
    }

    /**
     * Fill the date field by entry name (MM/DD format)
     */
    protected function fillDateFieldByName(string $dateString): void
    {
        try {
            $date = Carbon::parse($dateString);

            // Use JavaScript to find and fill the VISIBLE date inputs
            $this->client->executeScript('
                // Find month input by aria-label
                const monthInput = document.querySelector("input[aria-label=\"Month\"]");
                const dayInput = document.querySelector("input[aria-label=\"Day of the month\"]");
                
                if (!monthInput || !dayInput) {
                    console.error("Could not find date inputs");
                    return;
                }
                
                // Fill month
                monthInput.scrollIntoView({behavior: "instant", block: "center"});
                monthInput.focus();
                monthInput.value = "";
                monthInput.value = arguments[0];
                monthInput.dispatchEvent(new Event("input", {bubbles: true}));
                monthInput.dispatchEvent(new Event("change", {bubbles: true}));
                
                // Fill day
                dayInput.scrollIntoView({behavior: "instant", block: "center"});
                dayInput.focus();
                dayInput.value = "";
                dayInput.value = arguments[1];
                dayInput.dispatchEvent(new Event("input", {bubbles: true}));
                dayInput.dispatchEvent(new Event("change", {bubbles: true}));
            ', [$date->format('m'), $date->format('d')]);
            
            usleep(300000); // 300ms
            
            echo "Filled date: {$date->format('m/d')}\n";
        } catch (\Exception $e) {
            echo "Error filling date: {$e->getMessage()}\n";
        }
    }

    /**
     * Check the email checkbox by finding the email receipt input
     */
    protected function checkEmailCheckboxByName(): void
    {
        try {
            // Wait for checkbox to be present
            $this->client->waitFor("div[role='checkbox']", 10);
            
            // The email checkbox is controlled by a hidden input named 'emailReceipt'
            // We need to find the visible checkbox element
            $checkbox = $this->client->getCrawler()->filter("div[role='checkbox']")->first();

            if ($checkbox->count() > 0) {
                $isChecked = $checkbox->attr('aria-checked') === 'true';

                if (! $isChecked) {
                    // Use JavaScript to click the checkbox
                    $this->client->executeScript(
                        "arguments[0].scrollIntoView({behavior: 'instant', block: 'center'});"
                        . "arguments[0].click();",
                        [$checkbox->getElement(0)]
                    );
                    usleep(200000); // 200ms
                    
                    echo "Checked email checkbox\n";
                } else {
                    echo "Email checkbox already checked\n";
                }
            } else {
                echo "Warning: Could not find email checkbox\n";
            }
        } catch (\Exception $e) {
            echo "Error checking email checkbox: {$e->getMessage()}\n";
        }
    }

    /**
     * Close the browser
     */
    public function close(): void
    {
        if (isset($this->client)) {
            $this->client->quit();
        }
    }
}
