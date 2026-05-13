<?php
/*
* Purpose : passing Authentication config object to the configuration
*/

namespace Retailpay\Services;

use \CyberSource\Configuration;
use \CyberSource\Logging\LogConfiguration;
use \CyberSource\Authentication\Core\MerchantConfiguration;

class CybersourceConfiguration
{
    private $merchantConfig;
    private $intermediateMerchantConfig;

    private $authType;
    private $merchantID;
    private $apiKeyID;
    private $secretKey;
    private $useMetaKey;
    private $portfolioID;
    private $keyAlias;
    private $keyPass;
    private $keyFilename;
    private $keyDirectory;
    private $runEnv;
    private $IntermediateHost;
    private $jwePEMFileDirectory;
    private $enableClientCert;
    private $clientCertDirectory;
    private $clientCertFile;
    private $clientCertPassword;
    private $clientId;
    private $clientSecret;
    private $enableLogging;
    private $debugLogFile;
    private $errorLogFile;
    private $logDateFormat;
    private $logFormat;
    private $logMaxFiles;
    private $logLevel;
    private $enableMasking;

    //initialize variable on constructor
    function __construct()
    {

        $settings = $this->getCscartSetting();

        $this->authType = "http_signature"; //http_signature/jwt

        //Cybersource Account
        // $this->merchantID = "livegroup_ts47i00061";
        // $this->apiKeyID = "1901af47-b559-4e7b-aed3-ce7d267be1c7";
        // $this->secretKey = "IYu7QfHwNFAGGnHCESZDArXKQ+wBJPXwfgqQ5xsZh/E=";

        $this->merchantID = $settings['merchant_id'];
        $this->apiKeyID = $settings['api_key'];
        $this->secretKey = $settings['secret_key'];

        // MetaKey configuration [Start]
        $this->useMetaKey = false;
        $this->portfolioID = "";
        // MetaKey configuration [End]

        $this->keyAlias = "testrest";
        $this->keyPass = "testrest";
        $this->keyFilename = "testrest";
        $this->keyDirectory = "Resources/";

        if ($settings['environment'] == 'staging') {
            $this->runEnv = "apitest.cybersource.com";
        } else {
            $this->runEnv = "api.cybersource.com";
        }


        // new property has been added for user to configure the base path so that request can route the API calls via Azure Management URL.
        // Example: If intermediate url is https://manage.windowsazure.com then in property input can be same url or manage.windowsazure.com.
        $this->IntermediateHost = "https://manage.windowsazure.com";

        //PEM Key file path for decoding JWE Response Enter the folder path where the .pem file is located.
        // It is optional property, require adding only during JWE decryption.
        $this->jwePEMFileDirectory = "Resources/NetworkTokenCert.pem";

        //OAuth related config
        $this->enableClientCert = false;
        $this->clientCertDirectory = "Resources/";
        $this->clientCertFile = "";
        $this->clientCertPassword = "";
        $this->clientId = "";
        $this->clientSecret = "";

        // New Logging
        $this->enableLogging = true;
        $this->debugLogFile = __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "Log" . DIRECTORY_SEPARATOR . "debugTest.log";
        $this->errorLogFile = __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "Log" . DIRECTORY_SEPARATOR . "errorTest.log";
        $this->logDateFormat = "Y-m-d\TH:i:s";
        $this->logFormat = "[%datetime%] [%level_name%] [%channel%] : %message%\n";
        $this->logMaxFiles = 3;
        $this->logLevel = "debug";
        $this->enableMasking = true;

        $this->merchantConfigObject();
        $this->merchantConfigObjectForIntermediateHost();
        $this->jwePEMFileDirectory = "Resources" . DIRECTORY_SEPARATOR . "NetworkTokenCert.pem";
    }

    function getCscartSetting(): array
    {

        $data = [
            'api_key' => '',
            'secret_key' => '',
            'environment' => '',
            'merchant_id' => '',
        ];

        $payment_id = isset($_POST['payment_id']) ? $_POST['payment_id'] : 0;
        if(! ( $payment_id > 0) ){
            return $data;
        }

        $row = db_get_row("SELECT processor_params FROM ?:payments WHERE template LIKE ?l AND payment_id = ?i LIMIT 1", '%retailpay.tpl', $payment_id);
        
        if (empty($row['processor_params'])) {
            return $data;
        }

        $settings = @unserialize($row['processor_params']);

        if (!is_array($settings)) {
            return $data;
        }

        $environment = (isset($settings['environment'])) ? $settings['environment'] : 'production';
        if ($environment == 'staging') {
            $data = [
                'environment' => $environment,
                'merchant_id' => $settings['merchant_id_stage'],
                'api_key' => $settings['api_key_stage'],
                'secret_key' => $settings['secret_key_stage'],
            ];
        } else {
            $data = [
                'environment' => $environment,
                'merchant_id' => $settings['merchant_id_prod'],
                'api_key' => $settings['api_key_prod'],
                'secret_key' => $settings['secret_key_prod'],
            ];
        }
        return $data;
    }

    //creating merchant config object
    function merchantConfigObject()
    {
        if (!isset($this->merchantConfig)) {
            $config = new MerchantConfiguration();
            $config->setauthenticationType(strtoupper(trim($this->authType)));
            $config->setMerchantID(trim($this->merchantID));
            $config->setApiKeyID($this->apiKeyID);
            $config->setSecretKey($this->secretKey);
            $config->setKeyFileName(trim($this->keyFilename));
            $config->setKeyAlias($this->keyAlias);
            $config->setKeyPassword($this->keyPass);
            $config->setUseMetaKey($this->useMetaKey);
            $config->setPortfolioID($this->portfolioID);
            $config->setKeysDirectory(__DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . $this->keyDirectory);
            $config->setJwePEMFileDirectory($this->jwePEMFileDirectory);
            $config->setRunEnvironment($this->runEnv);

            // New Logging
            $logConfiguration = new LogConfiguration();
            $logConfiguration->enableLogging($this->enableLogging);
            $logConfiguration->setDebugLogFile($this->debugLogFile);
            $logConfiguration->setErrorLogFile($this->errorLogFile);
            $logConfiguration->setLogDateFormat($this->logDateFormat);
            $logConfiguration->setLogFormat($this->logFormat);
            $logConfiguration->setLogMaxFiles($this->logMaxFiles);
            $logConfiguration->setLogLevel($this->logLevel);
            $logConfiguration->enableMasking($this->enableMasking);
            $config->setLogConfiguration($logConfiguration);

            $config->validateMerchantData();
            $this->merchantConfig = $config;
        } else {
            return $this->merchantConfig;
        }
    }

    //creating merchant config for intermediate host object
    function merchantConfigObjectForIntermediateHost()
    {
        if (!isset($this->intermediateMerchantConfig)) {
            $config = new MerchantConfiguration();
            $config->setauthenticationType(strtoupper(trim($this->authType)));
            $config->setMerchantID(trim($this->merchantID));
            $config->setApiKeyID($this->apiKeyID);
            $config->setSecretKey($this->secretKey);
            $config->setKeyFileName(trim($this->keyFilename));
            $config->setKeyAlias($this->keyAlias);
            $config->setKeyPassword($this->keyPass);
            $config->setUseMetaKey($this->useMetaKey);
            $config->setPortfolioID($this->portfolioID);
            $config->setKeysDirectory(__DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . $this->keyDirectory);
            $config->setRunEnvironment($this->runEnv);
            $config->setIntermediateHost($this->IntermediateHost);

            // New Logging
            $logConfiguration = new LogConfiguration();
            $logConfiguration->enableLogging($this->enableLogging);
            $logConfiguration->setDebugLogFile($this->debugLogFile);
            $logConfiguration->setErrorLogFile($this->errorLogFile);
            $logConfiguration->setLogDateFormat($this->logDateFormat);
            $logConfiguration->setLogFormat($this->logFormat);
            $logConfiguration->setLogMaxFiles($this->logMaxFiles);
            $logConfiguration->setLogLevel($this->logLevel);
            $logConfiguration->enableMasking($this->enableMasking);
            $config->setLogConfiguration($logConfiguration);

            $config->validateMerchantData();
            $this->intermediateMerchantConfig = $config;
        } else {
            return $this->intermediateMerchantConfig;
        }
    }


    function ConnectionHost(): Configuration
    {
        $merchantConf = $this->merchantConfigObject();
        $config = new Configuration();
        $config->setHost($merchantConf->getHost());
        $config->setLogConfiguration($merchantConf->getLogConfiguration());
        return $config;
    }

    function ConnectionHostForIntermediateHost()
    {
        $intermediatemerchantConf = $this->merchantConfigObjectForIntermediateHost();
        $config = new Configuration();
        $config->setHost($intermediatemerchantConf->getHost());
        $config->setLogConfiguration($intermediatemerchantConf->getLogConfiguration());
        return $config;
    }

    function FutureDate($format)
    {
        if ($format) {
            $rdate = date("Y-m-d", strtotime("+7 days"));
            $retDate = date($format, strtotime($rdate));
        } else {
            $retDate = date("Y-m", strtotime("+7 days"));
        }
        echo $retDate;
        return $retDate;
    }

    function CallTestLogging($testId, $apiName, $responseMessage)
    {
        $runtime = date('d-m-Y H:i:s');
        $file = fopen("./CSV_Files/TestReport/TestResults.csv", "a+");
        fputcsv($file, array($testId, $runtime, $apiName, $responseMessage));
        fclose($file);
    }

    function downloadReport($downloadData, $fileName)
    {
        $filePathName = __DIR__ . DIRECTORY_SEPARATOR . $fileName;
        $file = fopen($filePathName, "w");
        fwrite($file, $downloadData);
        fclose($file);
        return __DIR__ . '\\' . $fileName;
    }
}
