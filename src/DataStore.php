<?php

namespace PgFactory\PageFactory;

use Error;
use Kirby\Data\Data;
use PgFactory\DataManager\DataManager;

 // meta keys:
if (!defined('PFY_TIMESTAMP')) {
    define('PFY_TIMESTAMP', '_timestamp');
}
if (!defined('PFY_RECKEY')) {
    define('PFY_RECKEY', '_reckey');
}
if (!defined('PFY_DB_METAREC_KEY')) {
    define('PFY_DB_METAREC_KEY', '_META');
}
if (!defined('SUPPORTED_FILE_TYPES')) {
    define('SUPPORTED_FILE_TYPES', 'yaml,json,csv,txt');
}

class DataStore extends DataManager
{
    // timings:
//    protected const DEFAULT_MAX_REC_LOCK_TIME     = 600; // sec
//    protected const DEFAULT_MAX_REC_BLOCKING_TIME = 2; // sec
//    protected const DEFAULT_KEEP_DATA_DURATION    = 12; // month
//    protected const MAX_DB_FILE_SIZE              = 10485760; // 10MB
//    protected const DB_FILE_BLOCKING_MAX_TIME     = 2000; // 500; //ms
//    protected const DB_FILE_BLOCKING_CYCLE_TIME   = 1000; //us
//    protected const DB_FILE_BLOCKING_CYCLES       = self::DB_FILE_BLOCKING_MAX_TIME / self::DB_FILE_BLOCKING_CYCLE_TIME;
//
//    // data archive:
//    protected const ARCHIVE_SUBPATH               = '-archive/';
//
//    protected const DATASTORE_DEFAULT_REC = [
//        PFY_DB_METAREC_KEY => [
//            PFY_TIMESTAMP       => 0,
//            PFY_RECKEY          => '',
//            '_lock'             => false,
//            '_lockedBy'         => false,
//            'maxRecLockTime'    => 0,
//        ]
//    ];
//
//    protected $name;
//    protected $file;
//    protected $cacheFile;
//    protected $obfuscateRecKeys;
//    protected $options;
//    protected $includeMeta;
//    protected array $data = [];
//    protected $masterFileRecKeyType;    // rec key type as to appear externally (e.g. in Yaml file)
//    protected $recKeyType;              // rec key type used internally, default: hash
//    protected $nRows;
//    protected $lastModified = 0;
//    protected $maxRecLockTime;
//    protected $maxRecBlockingTime;
//    protected $avoidDuplicates;
//    protected static bool|null $dev = false;
//    protected int $keepDataThreshold = 0; // unix-time
//    protected string|false $keepDataOnField; // field-name
//    private string $lastCreatedRecKey = '';
    private ?array $data = null;
    private ?array $dataWithMeta = null;
    private ?string $lastCreatedRecKey = null;

    /**
     * Constructor: makes data available
     * @param string|array $source path to the data file, or an array of DataManager
     *     options (e.g. a union of several sources given as 'sources' => [...])
     * @param array $options :
     *     'includeMeta'
     *     'readWriteMode'
     *     'maxRecLockTime'
     *     'maxRecBlockingTime'
     *     'recKeyType'
     *     'recKeySort'
     *     'recKeySortOnElement'
     *     'recKeyExcludeUid'
     *     'masterFileRecKeys'
     *     'keepDataDuration'
     * @throws \Exception
     */
    public function __construct(string|array $source, array $options = [])
    {
        if (is_array($source)) {
            // options array for DataManager (e.g. union of several sources via 'sources'):
            parent::__construct(array_merge($source, $options));
        } else {
            $options['source'] = $source;
            parent::__construct($options);
        }

    } // __construct


    /**
     * @param bool $includeMetaFields
     * @return array
     */
    public function data(bool $includeMetaFields = false): array
    {
        if ($includeMetaFields) {
            if ($this->dataWithMeta === null) {
                $this->dataWithMeta = parent::data(true);
            }
            return $this->dataWithMeta;
        } else {
            if ($this->data === null) {
                $this->data = parent::data();
            }
            return $this->data;
        }
    } // data


    /**
     * Adds a data record (not DataRec) to datasource.
     * Optionally, if $recKeyToUse is given, overwrites a possibly existing record with same key.
     * @param array $rec
     * @param bool $flush
     * @param $recKeyToUse
     * @return bool
     * @throws \Exception
     */
    public function addRec(array $rec, bool $flush = true, $recKeyToUse = false): bool
    {
        if ($recKeyToUse) {
            // existing record: merge-update; new record: insert with the given key
            // (with a union, $recKeyToUse should be the full key '<source name>:<key>'):
            $this->lastCreatedRecKey = parent::addOrUpdate((string)$recKeyToUse, $rec);
            return true;
        }
        // no key: insert with generated key; refused as duplicate => null:
        $this->lastCreatedRecKey = parent::add($rec);
        return (bool)$this->lastCreatedRecKey;
//        if ($recKeyToUse) {
//            if ($this->obfuscateRecKeys) {
//                $recKey = $this->deObfuscateRecKey($recKeyToUse);
//            } else {
//                $recKey = $recKeyToUse;
//            }
//        } else {
//            $recKey = createHash();
//        }
//        $origRec = $this->data[$recKey] ?? [];
//        if ($origRec) {
//            $this->data[$recKey] = $rec + $origRec;
//        } else {
//            if ($this->avoidDuplicates) {
//                if ($this->recExists($rec)) {
//                    return false; // duplicate found; lastCreatedRecKey left unchanged
//                }
//            }
//            if (!isset($rec[PFY_DB_METAREC_KEY])) {
//                $rec[PFY_DB_METAREC_KEY] = [];
//            }
//            $rec[PFY_DB_METAREC_KEY][PFY_RECKEY] = $recKey;
//            $rec[PFY_DB_METAREC_KEY][PFY_TIMESTAMP] = time();
//            $rec[PFY_DB_METAREC_KEY]['_lock'] = false;
//            $rec[PFY_DB_METAREC_KEY]['_lockedBy'] = '';
//            $rec[PFY_DB_METAREC_KEY] += self::DATASTORE_DEFAULT_REC[PFY_DB_METAREC_KEY];
//            $this->data[$recKey] = $rec;
//        }
//        $this->lastCreatedRecKey = $recKey; // -> to be picked up by consecutive ->recId() call
//
//        if ($flush) {
//            $this->flush();
//        }
//        $this->nRows = sizeof($this->data);
//        return true;
    } // addRec


    /**
     * @param array $rec
     * @param $recKey
     * @param bool $flush
     * @return bool
     * @throws \Exception
     */
    public function updateRec(array $rec, $recKey, bool $flush = true): bool
    {
        parent::update($recKey, $rec);
        return true;
    } // updateRec



    public function deleteRec($key, bool $flush = false): object
    {
        parent::delete($key);
        return $this;
    } // deleteRec


    /**
     * Invalidate this class's own data cache when the datasource is modified
     * (the parent invalidates its records cache); this keeps the old behaviour
     * where ->data() always reflects preceding writes on the same instance.
     * @param callable $fn
     * @return mixed
     */
    protected function write(callable $fn): mixed
    {
        $this->data = null;
        $this->dataWithMeta = null;
        return parent::write($fn);
    } // write


    /**
     * @param array $data
     * @param bool $flush
     * @return object|$this
     * @throws \Exception
     */
//    public function write(array $data, bool $flush = true): object
//    {
//        $this->convertToInternalFormat($data);
//
//        if ($flush) {
//            $this->flush();
//        }
//        $this->nRows = sizeof($this->data);
//        return $this;
//    } // write


    public function getElementKeys(bool $includeMeta = false): array
    {
        $elementKeys = [];
        foreach ($this->data() as $rec) {
            foreach ($rec as $key => $value) {
                $elementKeys[$key] = true;
            }
        }
        $elementKeys = array_keys($elementKeys);
        if ($includeMeta) {
            $elementKeys[] = PFY_RECKEY;
            $elementKeys[] = PFY_TIMESTAMP;
        }
        return $elementKeys;
    } // getElementKeys


    /**
     * @param string $recKey
     * @param bool $includeMeta
     * @return array|null
     */
    public function getRec(string $recKey, bool $includeMeta = false): array|null
    {
        $data = $this->data();
        $rec = $data[$recKey] ?? null;
        if ($rec && !$includeMeta) {
            unset($rec[PFY_DB_METAREC_KEY]);
        }
        return $rec;
    } // getRec


    /**
     * @return string
     */
    public function recId(): string
    {
//        throw new \Exception("DataStore::recId(): not implemented yet.");
        return $this->lastCreatedRecKey;
    } // recId


    /**
     * @param $rec
     * @return bool
     */
    public function recExists(array $rec): bool
    {
        $dataStr = strtolower(json_encode($this->data()));
        $newRec = strtolower(rtrim(json_encode($rec), '}'));
        return str_contains($dataStr, $newRec);
    } // recExists



    /**
     * Returns the n-th data record
     * @param mixed $n
     * @return mixed
     */
    public function nth(mixed $n): mixed
    {
        $data = $this->data();
        if (isset($data[$n])) {
            return $data[$n];
        }
        if (is_int($n)) {
            $uids = array_keys($data);
            $uid = $uids[$n] ?? false;
            if ($uid !== false) {
                return $data[$uid];
            }
        }
        return null;
    } // nth


    /**
     * Returns the sum of specified data element in all records
     * @param string|false $onField
     * @return int
     */
    public function sum(string|false $onField = false): int
    {
        $data = $this->data();
        if (!$onField) {
            return is_array($data) ? sizeof($data) : 0;
        } else {
            $count = 0;
            if (is_array($data)) {
                foreach ($data as $rec) {
                    if (isset($rec[$onField])) {
                        $count += $rec[$onField];
                    }
                }
            }
            return $count;
        }
    } // sum


    /**
     * Writes datasource a) to master-file and b) to cache file
     * @return void
     * @throws \Exception
     */
    public function flush(bool $cacheOnly = false): void
    {
    } // flush



    /**
     * @param string $recKey
     * @return bool
     */
    public function lockRec(string $recKey): bool
    {
        return parent::lock($recKey);
    } // lockRec


    /**
     * @param string $recKey
     * @return bool
     */
    public function unlockRec(string $recKey): bool
    {
        return parent::unlock($recKey);
    } // unlockRec


    /**
     * @param string $recKey
     * @return bool
     */
    public function isRecLocked(string $recKey): bool
    {
        return parent::isLocked($recKey);
    } // isRecLocked


    /**
     * @param bool $force
     * @return void
     * @throws \Exception
     */
    public function unlockAllRecs(bool $force = false): void
    {
        $data = $this->data(true);
        foreach ($data as $rec) {
            $key = $rec[PFY_RECKEY]??false;
            if (!$key) {
                throw new \Exception("Error in data: key missing for record " . var_r($rec));
            }
            parent::unlock($key);
        }
    } // unlockAllRecs


} // DataStore